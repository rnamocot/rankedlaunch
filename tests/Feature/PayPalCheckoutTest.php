<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'rankedlaunch.payment_provider' => 'paypal',
            'rankedlaunch.paypal.client_id' => 'client',
            'rankedlaunch.paypal.client_secret' => 'secret',
            'rankedlaunch.paypal.webhook_id' => 'WH-1',
            'rankedlaunch.paypal.sandbox' => true,
        ]);
    }

    /**
     * @return array{0: User, 1: Product}
     */
    private function draftProduct(): array
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'AI', 'slug' => 'ai']);
        $product = Product::create([
            'user_id' => $user->id, 'category_id' => $category->id, 'name' => 'Acme', 'slug' => 'acme',
            'url' => 'https://acme.test', 'tagline' => 't', 'description' => str_repeat('x', 50), 'status' => 'draft',
        ]);

        return [$user, $product];
    }

    private function pendingPayment(Product $product, string $orderId = 'ORDER-1'): Payment
    {
        $product->update(['status' => 'awaiting_payment', 'requested_plan' => 'pro', 'requested_launch_date' => today()->addDays(3)]);

        return Payment::create([
            'user_id' => $product->user_id, 'product_id' => $product->id, 'provider' => 'paypal',
            'provider_order_id' => $orderId, 'plan' => 'pro', 'amount' => 2000, 'status' => 'pending',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function completedOrder(Payment $payment, string $value = '20.00'): array
    {
        return [
            'id' => $payment->provider_order_id,
            'status' => 'COMPLETED',
            'payer' => ['email_address' => 'buyer@example.com'],
            'purchase_units' => [[
                'custom_id' => (string) $payment->id,
                'payments' => ['captures' => [[
                    'id' => 'CAP-1', 'status' => 'COMPLETED', 'custom_id' => (string) $payment->id,
                    'amount' => ['value' => $value, 'currency_code' => 'USD'],
                ]]],
            ]],
        ];
    }

    public function test_choosing_pro_creates_a_paypal_order_and_redirects_to_approval(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v2/checkout/orders' => Http::response(['id' => 'ORDER-9', 'links' => [
                ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-9'],
            ]], 201),
        ]);
        [$user, $product] = $this->draftProduct();

        $this->actingAs($user)->post('/submit/acme/launch', ['plan' => 'pro', 'when' => 'now'])
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-9');

        $payment = Payment::sole();
        $this->assertSame('ORDER-9', $payment->provider_order_id);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders')
            && $request['purchase_units'][0]['amount']['value'] === number_format($payment->amount / 100, 2, '.', '')
            && $request['purchase_units'][0]['custom_id'] === (string) $payment->id
            && $request['payment_source']['paypal']['experience_context']['landing_page'] === 'GUEST_CHECKOUT');
    }

    public function test_returning_from_paypal_captures_and_activates_pro(): void
    {
        [$user, $product] = $this->draftProduct();
        $payment = $this->pendingPayment($product);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v2/checkout/orders/ORDER-1/capture' => Http::response($this->completedOrder($payment), 201),
        ]);

        $this->get(route('checkout.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']))
            ->assertRedirect(route('launch.hub', ['product' => $product, 'paid' => 1]));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(2000, $payment->fresh()->amount);
        $this->assertSame('pro', $product->fresh()->plan);
        $this->assertTrue($product->fresh()->is_dofollow);
    }

    public function test_return_with_a_different_order_token_does_not_capture(): void
    {
        Http::fake();
        [$user, $product] = $this->draftProduct();
        $payment = $this->pendingPayment($product);

        $this->get(route('checkout.paypal.return', ['payment' => $payment, 'token' => 'SOMEONE-ELSES']))
            ->assertRedirect(route('launch.hub', $product))
            ->assertSessionHasErrors('plan');

        Http::assertNothingSent();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_underpaid_capture_does_not_activate(): void
    {
        [$user, $product] = $this->draftProduct();
        $payment = $this->pendingPayment($product);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/capture' => Http::response($this->completedOrder($payment, '1.00'), 201),
        ]);

        $this->get(route('checkout.paypal.return', ['payment' => $payment, 'token' => 'ORDER-1']))
            ->assertSessionHasErrors('plan');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNotSame('pro', $product->fresh()->plan);
    }

    public function test_webhook_requires_paypal_verification_and_activates_once(): void
    {
        [$user, $product] = $this->draftProduct();
        $payment = $this->pendingPayment($product);
        $verification = 'FAILURE';
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v1/notifications/verify-webhook-signature' => function () use (&$verification) {
                return Http::response(['verification_status' => $verification]);
            },
            '*/v2/checkout/orders/ORDER-1' => Http::response($this->completedOrder($payment)),
        ]);

        $send = fn () => $this->call('POST', '/webhooks/paypal', [], [], [], [
            'HTTP_paypal-transmission-sig' => 'sig', 'HTTP_paypal-transmission-id' => 'id',
            'HTTP_paypal-transmission-time' => now()->toIso8601String(), 'HTTP_paypal-auth-algo' => 'SHA256withRSA',
            'HTTP_paypal-cert-url' => 'https://api.paypal.com/cert', 'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['id' => 'CAP-1', 'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-1']]],
        ]));

        $send()->assertStatus(401);
        $this->assertSame('pending', $payment->fresh()->status);

        $verification = 'SUCCESS';
        $send()->assertOk();
        $send()->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pro', $product->fresh()->plan);
        $this->assertSame(1, ActivityLog::where('type', 'payment')->count());
    }

    public function test_a_pro_credit_bought_without_a_product_is_captured_and_kept_for_later(): void
    {
        $maker = User::factory()->create();
        $credit = Payment::create([
            'user_id' => $maker->id, 'product_id' => null, 'provider' => 'paypal',
            'provider_order_id' => 'ORDER-C', 'plan' => 'pro', 'amount' => 2000, 'status' => 'pending',
        ]);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v2/checkout/orders/ORDER-C/capture' => Http::response($this->completedOrder($credit), 201),
        ]);

        $this->get(route('checkout.paypal.return', ['payment' => $credit, 'token' => 'ORDER-C']))
            ->assertRedirect(route('submit'));

        $this->assertSame('paid', $credit->fresh()->status);
        $this->assertSame(1, $maker->proCreditCount());
    }
}
