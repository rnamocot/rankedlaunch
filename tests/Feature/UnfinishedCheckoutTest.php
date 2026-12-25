<?php

namespace Tests\Feature;

use App\Mail\LaunchEmail;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UnfinishedCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function unfinished(string $name = 'Acme', array $product = []): Payment
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);
        $app = new Product;
        $app->forceFill($product + [
            'user_id' => User::factory()->create()->id, 'category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug(),
            'url' => 'https://acme.test', 'tagline' => 't', 'description' => str_repeat('x', 50), 'status' => 'awaiting_payment', 'plan' => 'free',
            'requested_plan' => 'pro', 'requested_launch_date' => today()->addDays(2),
        ])->save();

        return Payment::create(['user_id' => $app->user_id, 'product_id' => $app->id, 'provider' => 'paypal', 'plan' => 'pro', 'amount' => 2000]);
    }

    public function test_someone_who_leaves_checkout_gets_one_reminder(): void
    {
        Mail::fake();
        $payment = $this->unfinished();

        $this->artisan('launches:send-emails');
        Mail::assertNothingSent(); // time to come back by themselves

        $this->travel(4)->hours();
        $this->artisan('launches:send-emails');
        $this->artisan('launches:send-emails');

        Mail::assertSent(LaunchEmail::class, 1);
        Mail::assertSent(LaunchEmail::class, function (LaunchEmail $mail) use ($payment) {
            $mail->assertSeeInHtml('You haven’t been charged')->assertSeeInHtml('Launch free instead')->assertSeeInHtml('Unsubscribe');

            return $mail->type === 'checkout_reminder' && $mail->product->is($payment->product);
        });
    }

    public function test_no_reminder_after_paying_unsubscribing_or_two_weeks(): void
    {
        Mail::fake();
        $paid = $this->unfinished('Paid Later');
        Payment::create(['user_id' => $paid->user_id, 'provider' => 'paypal', 'plan' => 'pro', 'amount' => 2000, 'status' => 'paid']);
        $this->unfinished('Opted Out')->user->forceFill(['marketing_opt_out_at' => now()])->save();
        $this->unfinished('Old One')->forceFill(['created_at' => now()->subDays(20)])->save();

        $this->travel(4)->hours();
        $this->artisan('launches:send-emails');
        config(['rankedlaunch.checkout_reminders' => false]);
        $this->unfinished('Switched Off');
        $this->travel(4)->hours();
        $this->artisan('launches:send-emails');

        Mail::assertNothingSent();
    }

    public function test_the_maker_can_finish_paying_in_one_click_or_launch_free(): void
    {
        $payment = $this->unfinished('Acme', ['requested_launch_date' => today()->subDays(4)]);
        $product = $payment->product;

        $this->actingAs($payment->user)->get('/dashboard')->assertOk()->assertSee('Finish upgrading Acme to Pro');
        $this->get("/dashboard/{$product->slug}")->assertOk()->assertSee('Launch free instead');

        $this->post("/dashboard/{$product->slug}/upgrade")->assertRedirect();
        $retry = Payment::latest('id')->first();
        $this->post("/checkout/{$retry->id}/simulate")->assertRedirect();

        $product->refresh();
        $this->assertSame('pro', $product->plan);
        $this->assertTrue($product->launch_date->isToday()); // the day they first picked has passed
        $this->get('/dashboard')->assertDontSee('Payment not finished');
    }

    public function test_admin_sees_who_stopped_at_payment(): void
    {
        $this->unfinished();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')->assertSee('1 person stopped at payment');
    }
}
