<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\EmailController;
use App\Mail\LaunchEmail;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProOfferEmailTest extends TestCase
{
    use RefreshDatabase;

    private function launch(string $name, array $attributes = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);

        $product = new Product;
        $product->forceFill($attributes + [
            'user_id' => User::factory()->create()->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => str($name)->slug(), 'url' => 'https://'.str($name)->slug().'.test', 'tagline' => 'Does things',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'plan' => 'free',
            'launch_date' => today()->subDays(3),
            // Earlier lifecycle emails already went out, so only the Pro offer is due.
            'notified_tomorrow_at' => now(), 'notified_live_at' => now(), 'notified_results_at' => now(),
        ])->save();

        return $product;
    }

    public function test_free_launches_get_one_pro_offer_three_days_after_launch(): void
    {
        Mail::fake();
        $due = $this->launch('Due App');
        $this->launch('Too Fresh', ['launch_date' => today()->subDay()]);
        $this->launch('Already Pro', ['plan' => 'pro']);
        $admin = $this->launch('Admin App');
        $admin->user->forceFill(['is_admin' => true])->save();

        $this->artisan('launches:send-emails')->assertSuccessful();
        $this->artisan('launches:send-emails')->assertSuccessful();

        Mail::assertSent(LaunchEmail::class, 1);
        Mail::assertSent(LaunchEmail::class, fn (LaunchEmail $mail) => $mail->type === 'pro_offer' && $mail->product->is($due));
        $this->assertNotNull($due->fresh()->notified_pro_offer_at);
    }

    public function test_pro_offer_email_shows_the_makers_numbers_and_upgrade_link(): void
    {
        $product = $this->launch('Numbers App', ['views_count' => 321]);

        $html = (new LaunchEmail($product, 'pro_offer'))->render();

        $this->assertStringContainsString('Give Numbers App a second launch week', (new LaunchEmail($product, 'pro_offer'))->envelope()->subject);
        $this->assertStringContainsString('321', $html);
        $this->assertStringContainsString(route('launch.hub', $product).'#upgrade', $html);
    }

    public function test_pro_offer_has_one_click_unsubscribe_and_opted_out_users_are_skipped(): void
    {
        $product = $this->launch('Opt App');

        $headers = (new LaunchEmail($product, 'pro_offer'))->headers()->text;
        $this->assertStringContainsString('/email/unsubscribe/'.$product->user_id, $headers['List-Unsubscribe']);
        $this->assertSame('List-Unsubscribe=One-Click', $headers['List-Unsubscribe-Post']);
        $this->assertSame([], (new LaunchEmail($product, 'live'))->headers()->text);

        $url = URL::signedRoute('email.unsubscribe', ['user' => $product->user_id]);
        $this->get('/email/unsubscribe/'.$product->user_id)->assertForbidden();
        $this->post($url)->assertNoContent();
        $this->assertNotNull($product->user->fresh()->marketing_opt_out_at);
        $this->get($url)->assertOk()->assertSee('You’re unsubscribed');

        Mail::fake();
        $this->artisan('launches:send-emails')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_admin_can_preview_every_email_and_send_a_test_to_themselves(): void
    {
        $product = $this->launch('Preview App');
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.emails', ['type' => 'pro_offer', 'product' => $product->id]))
            ->assertOk()->assertSee('Give Preview App a second launch week');

        foreach (array_keys(EmailController::TYPES) as $type) {
            $this->actingAs($admin)->get(route('admin.emails.preview', ['product' => $product, 'type' => $type]))->assertOk();
        }

        // Preview unsubscribe links point at the admin, never the maker.
        $this->actingAs($admin)->get(route('admin.emails.preview', ['product' => $product, 'type' => 'pro_offer']))
            ->assertSee('/email/unsubscribe/'.$admin->id, false)->assertDontSee('/email/unsubscribe/'.$product->user_id.'?', false);

        Mail::fake();
        $this->actingAs($admin)->post(route('admin.emails.test', $product), ['type' => 'live'])->assertSessionHasNoErrors();
        Mail::assertSent(LaunchEmail::class, fn (LaunchEmail $mail) => $mail->hasTo('admin@example.com') && $mail->type === 'live');

        $this->actingAs($product->user)->get(route('admin.emails'))->assertNotFound();
    }
}
