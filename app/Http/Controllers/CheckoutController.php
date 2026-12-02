<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use App\Services\LemonSqueezy;
use App\Services\PayPal;
use App\Services\PlanActivator;
use App\Services\Polar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckoutController extends Controller
{
    /** Local-only stand-in for the payment page, so the flow can be tested without LemonSqueezy. */
    public function simulate(Request $request, Payment $payment)
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        abort_unless($payment->user_id === $request->user()->id, 403);

        return view('checkout-simulate', ['payment' => $payment->load('product')]);
    }

    public function simulateComplete(Request $request, Payment $payment, PlanActivator $activator)
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        abort_unless($payment->user_id === $request->user()->id, 403);

        if ($payment->status !== 'paid') {
            $payment->update(['status' => 'paid', 'provider' => 'simulated']);
            if ($payment->product) {
                $activator->activate($payment->product, $payment);
            }
        }

        return $this->afterPayment($payment);
    }

    public function webhook(Request $request, LemonSqueezy $lemon, PlanActivator $activator)
    {
        $payload = $request->getContent();

        if (! $lemon->validSignature($payload, $request->header('X-Signature'))) {
            return response('Invalid signature', 401);
        }

        $event = $request->json('meta.event_name');
        $custom = $request->json('meta.custom_data', []);

        if ($event !== 'order_created') {
            return response('Ignored');
        }

        $payment = Payment::with('product')->find($custom['payment_id'] ?? null);

        if (! $payment || ! $payment->product) {
            Log::warning('LemonSqueezy webhook: payment not found', ['custom' => $custom]);

            return response('Payment not found', 200);
        }

        if ($payment->status === 'paid') {
            return response('Already processed');
        }

        if ($request->json('data.attributes.status') !== 'paid') {
            return response('Not paid');
        }

        $this->markPaid($payment, $activator, [
            'provider' => 'lemonsqueezy',
            'provider_order_id' => (string) $request->json('data.id'),
            'amount' => (int) $request->json('data.attributes.total', $payment->amount),
            'currency' => $request->json('data.attributes.currency', 'USD'),
            'payload' => $request->json()->all(),
        ]);

        return response('OK');
    }

    public function polarWebhook(Request $request, Polar $polar, PlanActivator $activator)
    {
        $payload = $request->getContent();

        if (! $polar->validSignature($payload, $request->header('webhook-id'), $request->header('webhook-timestamp'), $request->header('webhook-signature'))) {
            return response('Invalid signature', 401);
        }

        if ($request->json('type') !== 'order.paid') {
            return response('Ignored', 202);
        }

        $payment = Payment::with('product')->find($request->json('data.metadata.payment_id'));

        if (! $payment || ! $payment->product) {
            Log::warning('Polar webhook: payment not found', ['metadata' => $request->json('data.metadata')]);

            return response('Payment not found', 202);
        }

        $this->adoptCheckoutEmail($payment, $request->json('data.customer.email') ?? $request->json('data.customer_email'));

        if ($payment->status !== 'paid') {
            $this->markPaid($payment, $activator, [
                'provider' => 'polar',
                'provider_order_id' => (string) $request->json('data.id'),
                'amount' => (int) ($request->json('data.total_amount') ?? $request->json('data.amount') ?? $payment->amount),
                'currency' => strtoupper((string) $request->json('data.currency', 'usd')),
                'payload' => $request->json()->all(),
            ]);
        }

        return response('OK', 202);
    }

    /** The buyer approved on PayPal and came back: capture the money and activate the plan. */
    public function paypalReturn(Request $request, Payment $payment, PayPal $paypal, PlanActivator $activator): RedirectResponse
    {
        $payment->load('product');
        $orderId = (string) $request->query('token');

        if ($payment->status === 'paid') {
            return $this->afterPayment($payment);
        }

        if ($orderId === '' || $orderId !== $payment->provider_order_id) {
            return $this->paymentFailed($payment, 'We could not match that PayPal payment. Please try again.');
        }

        try {
            $paid = $this->completePayPalOrder($payment, $paypal->capture($orderId), $paypal, $activator);
        } catch (Throwable $exception) {
            Log::error('PayPal capture failed', ['payment_id' => $payment->id, 'order_id' => $orderId, 'error' => $exception->getMessage()]);
            $paid = false;
        }

        if (! $paid) {
            return $this->paymentFailed($payment, 'PayPal did not complete the payment. You have not been charged. Please try again.');
        }

        return $this->afterPayment($payment->refresh());
    }

    /** Paid for a launch: its hub. Paid for a Pro credit (no product yet): the submit form. */
    private function afterPayment(Payment $payment): RedirectResponse
    {
        if ($payment->product) {
            return redirect()->route('launch.hub', ['product' => $payment->product, 'paid' => 1])->with('status', 'Payment received. Your launch is booked.');
        }

        return redirect()->route('submit')->with('status', 'Pro is paid. Submit your product and Pro is applied to it automatically.');
    }

    private function paymentFailed(Payment $payment, string $message): RedirectResponse
    {
        return ($payment->product ? redirect()->route('launch.hub', $payment->product) : redirect()->route('pricing'))
            ->withErrors(['plan' => $message]);
    }

    /**
     * Backup for buyers who close the tab after approving: capture on CHECKOUT.ORDER.APPROVED,
     * record on PAYMENT.CAPTURE.COMPLETED.
     */
    public function paypalWebhook(Request $request, PayPal $paypal, PlanActivator $activator): Response
    {
        if (! $paypal->validWebhook($request)) {
            return response('Invalid signature', 401);
        }

        $event = $request->json('event_type');
        $resource = $request->json('resource', []);

        $orderId = match ($event) {
            'CHECKOUT.ORDER.APPROVED' => $resource['id'] ?? null,
            'PAYMENT.CAPTURE.COMPLETED' => $resource['supplementary_data']['related_ids']['order_id'] ?? null,
            default => null,
        };

        if (! $orderId) {
            return response('Ignored');
        }

        $payment = Payment::with('product')->where('provider', 'paypal')->where('provider_order_id', $orderId)->first();

        if (! $payment) {
            Log::warning('PayPal webhook: payment not found', ['order_id' => $orderId, 'event' => $event]);

            return response('Payment not found');
        }

        if ($payment->status !== 'paid') {
            $order = $event === 'CHECKOUT.ORDER.APPROVED' ? $paypal->capture($orderId) : $paypal->order($orderId);
            $this->completePayPalOrder($payment, $order, $paypal, $activator);
        }

        return response('OK');
    }

    /**
     * Mark the payment paid if the order holds a completed capture for the full amount.
     *
     * @param  array<string, mixed>  $order
     */
    private function completePayPalOrder(Payment $payment, array $order, PayPal $paypal, PlanActivator $activator): bool
    {
        $capture = $paypal->completedCapture($order);

        if (! $capture || $capture['payment_id'] !== (string) $payment->id || $capture['amount'] < $payment->amount) {
            Log::warning('PayPal order not completed or mismatched', ['payment_id' => $payment->id, 'order' => $order['id'] ?? null, 'status' => $order['status'] ?? null]);

            return false;
        }

        // Atomic claim: the return page and the webhook can arrive together; only one activates the plan.
        $claimed = Payment::whereKey($payment->id)->where('status', '!=', 'paid')->update([
            'status' => 'paid',
            'provider' => 'paypal',
            'amount' => $capture['amount'],
            'currency' => $capture['currency'],
            'payload' => json_encode($order + ['capture_id' => $capture['id']]),
            'updated_at' => now(),
        ]);

        if ($claimed) {
            $this->adoptCheckoutEmail($payment, $capture['email']);
            // No product means a prepaid Pro credit: it's applied when the maker submits.
            if ($payment->product) {
                $activator->activate($payment->product, $payment->refresh());
            }
        }

        return true;
    }

    /**
     * X sign-ins may only have a placeholder email. If they typed a real one at
     * checkout, save it so launch emails reach them (unless another account uses it).
     */
    private function adoptCheckoutEmail(Payment $payment, ?string $email): void
    {
        $user = $payment->user;

        if (! $user || $user->deliverableEmail() || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        if (! User::where('email', $email)->exists()) {
            $user->forceFill(['email' => $email])->save();
        }
    }

    private function markPaid(Payment $payment, PlanActivator $activator, array $attributes): void
    {
        $payment->update(['status' => 'paid'] + $attributes);
        $activator->activate($payment->product, $payment);
    }
}
