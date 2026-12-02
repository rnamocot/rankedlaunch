<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayPal Orders v2: create an order, send the buyer to PayPal, capture it when they come back.
 * RankedLaunch is the merchant here (PayPal is only the processor).
 */
class PayPal
{
    public function name(): string
    {
        return 'paypal';
    }

    public function configured(): bool
    {
        return filled(config('rankedlaunch.paypal.client_id')) && filled(config('rankedlaunch.paypal.client_secret'));
    }

    public function webhookConfigured(): bool
    {
        return filled(config('rankedlaunch.paypal.webhook_id'));
    }

    private function baseUrl(): string
    {
        return config('rankedlaunch.paypal.sandbox') ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private function accessToken(): string
    {
        $cacheKey = 'paypal.token.'.md5(config('rankedlaunch.paypal.client_id').$this->baseUrl());

        return Cache::remember($cacheKey, now()->addMinutes(30), function (): string {
            return Http::asForm()
                ->withBasicAuth(config('rankedlaunch.paypal.client_id'), config('rankedlaunch.paypal.client_secret'))
                ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
                ->throw()
                ->json('access_token');
        });
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson()->asJson()->baseUrl($this->baseUrl());
    }

    /**
     * Create a PayPal order for the quoted amount and return the approval URL.
     * Without a product it's a prepaid Pro credit, used when the maker submits.
     */
    public function checkoutUrl(?Product $product, Payment $payment): string
    {
        $order = $this->api()
            ->withHeader('PayPal-Request-Id', 'rl-payment-'.$payment->id)
            ->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $payment->id,
                    'custom_id' => (string) $payment->id,
                    'description' => 'RankedLaunch '.ucfirst($payment->plan).' launch'.($product ? ': '.$product->name : ''),
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => $this->formatAmount($payment->amount),
                    ],
                ]],
                'payment_source' => [
                    'paypal' => [
                        'experience_context' => [
                            'brand_name' => 'RankedLaunch',
                            'shipping_preference' => 'NO_SHIPPING',
                            'user_action' => 'PAY_NOW',
                            // Open on the card form so buyers don't think they need a PayPal account.
                            'landing_page' => 'GUEST_CHECKOUT',
                            'return_url' => route('checkout.paypal.return', $payment),
                            'cancel_url' => $product ? route('launch.hub', $product) : route('pricing'),
                        ],
                    ],
                ],
            ])
            ->throw()
            ->json();

        $payment->update(['provider_order_id' => $order['id']]);

        $approveUrl = collect($order['links'] ?? [])->firstWhere('rel', 'payer-action')['href']
            ?? collect($order['links'] ?? [])->firstWhere('rel', 'approve')['href']
            ?? null;

        if (! $approveUrl) {
            throw new RuntimeException('PayPal did not return an approval link.');
        }

        return $approveUrl;
    }

    /**
     * Capture an approved order. If it was already captured (e.g. by the webhook), return the order as it is now.
     *
     * @return array<string, mixed>
     */
    public function capture(string $orderId): array
    {
        try {
            return $this->api()
                ->withHeader('PayPal-Request-Id', 'rl-capture-'.$orderId)
                ->withBody('{}')
                ->post('/v2/checkout/orders/'.$orderId.'/capture')
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            if ($exception->response->status() === 422) {
                return $this->order($orderId);
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function order(string $orderId): array
    {
        return $this->api()->get('/v2/checkout/orders/'.$orderId)->throw()->json();
    }

    /**
     * The completed capture inside an order, if any.
     *
     * @param  array<string, mixed>  $order
     * @return array{id: string, amount: int, currency: string, payment_id: string|null, email: string|null}|null
     */
    public function completedCapture(array $order): ?array
    {
        $unit = $order['purchase_units'][0] ?? [];
        $capture = collect($unit['payments']['captures'] ?? [])->firstWhere('status', 'COMPLETED');

        if (($order['status'] ?? null) !== 'COMPLETED' || ! $capture) {
            return null;
        }

        return [
            'id' => (string) $capture['id'],
            'amount' => (int) round(((float) $capture['amount']['value']) * 100),
            'currency' => strtoupper((string) $capture['amount']['currency_code']),
            'payment_id' => $capture['custom_id'] ?? $unit['custom_id'] ?? $unit['reference_id'] ?? null,
            'email' => $order['payer']['email_address'] ?? $order['payment_source']['paypal']['email_address'] ?? null,
        ];
    }

    /** Ask PayPal whether a webhook delivery really came from them. */
    public function validWebhook(Request $request): bool
    {
        $webhookId = config('rankedlaunch.paypal.webhook_id');
        $event = json_decode($request->getContent());

        if (! $webhookId || ! $event || ! $request->header('paypal-transmission-sig')) {
            return false;
        }

        $response = $this->api()->post('/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->header('paypal-auth-algo'),
            'cert_url' => $request->header('paypal-cert-url'),
            'transmission_id' => $request->header('paypal-transmission-id'),
            'transmission_sig' => $request->header('paypal-transmission-sig'),
            'transmission_time' => $request->header('paypal-transmission-time'),
            'webhook_id' => $webhookId,
            'webhook_event' => $event,
        ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
