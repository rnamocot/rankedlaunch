<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProPlanTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, array $attributes = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);
        $maker = User::factory()->create();

        return Product::create($attributes + [
            'user_id' => $maker->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => str($name)->slug(), 'url' => 'https://'.str($name)->slug().'.test', 'tagline' => 'Does things',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(), 'plan' => 'free',
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_pro_launches_show_the_pro_badge_and_free_ones_do_not(): void
    {
        $free = $this->product('Free App');
        $this->get(route('product', $free))->assertOk()->assertDontSee('pro-badge', false);

        $pro = $this->product('Pro App', ['plan' => 'pro']);
        $this->get(route('product', $pro))->assertOk()->assertSee('pro-badge', false);
        $this->get(route('profile', $pro->user->username))->assertSee('Pro maker');
        $this->get(route('profile', $free->user->username))->assertDontSee('Pro maker');
    }

    public function test_imported_listings_never_count_as_pro(): void
    {
        $listing = $this->product('Listed App', ['plan' => 'pro', 'source' => 'hn']);

        $this->assertFalse($listing->isPro());
        $this->assertSame(0, Product::pro()->count());
    }

    public function test_admin_pro_page_lists_pro_launches_with_paid_amount_and_filters(): void
    {
        $featured = $this->product('Featured Pro', ['plan' => 'pro', 'featured_until' => now()->addDays(3)]);
        $this->product('Upcoming Pro', ['plan' => 'pro', 'launch_date' => today()->addDays(5)]);
        $this->product('Free App');
        Payment::create(['user_id' => $featured->user_id, 'product_id' => $featured->id, 'provider' => 'paypal', 'plan' => 'pro', 'amount' => 2000, 'status' => 'paid']);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.pro'))->assertOk()
            ->assertSee('Featured Pro')->assertSee('Upcoming Pro')->assertDontSee('Free App')
            ->assertSee('$20');

        $this->actingAs($admin)->get(route('admin.pro', ['filter' => 'featured']))
            ->assertSee('Featured Pro')->assertDontSee('Upcoming Pro');

        $this->actingAs($admin)->get(route('admin.pro', ['filter' => 'upcoming']))
            ->assertSee('Upcoming Pro')->assertDontSee('Featured Pro');
    }

    public function test_extending_adds_seven_days_to_the_current_end_or_from_now(): void
    {
        $this->freezeSecond();
        $active = $this->product('Active Pro', ['plan' => 'pro', 'featured_until' => now()->addDays(2)]);
        $ended = $this->product('Ended Pro', ['plan' => 'pro', 'featured_until' => now()->subDay()]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.feature.extend', $active))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.feature.extend', $ended))->assertRedirect();

        $this->assertTrue($active->fresh()->featured_until->equalTo(now()->addDays(9)));
        $this->assertTrue($ended->fresh()->featured_until->equalTo(now()->addDays(7)));
    }

    public function test_pro_page_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.pro'))->assertNotFound();
    }

    public function test_a_live_free_launch_can_upgrade_and_its_feature_week_starts_today(): void
    {
        $product = $this->product('Old Launch', ['launch_date' => today()->subDays(10)]);

        $this->actingAs($product->user)->get(route('dashboard'))->assertOk()->assertSee('Upgrade to Pro');

        $response = $this->actingAs($product->user)->post(route('launch.upgrade', $product));
        $payment = Payment::sole();
        $response->assertRedirect(route('checkout.simulate', $payment));
        $this->assertSame('free', $product->fresh()->plan);

        $this->actingAs($product->user)->post(route('checkout.simulate', $payment));

        $product->refresh();
        $this->assertSame('pro', $product->plan);
        $this->assertTrue($product->launch_date->isSameDay(today()->subDays(10)));
        $this->assertTrue($product->featured_until->isSameDay(today()->addDays(7)));
    }

    public function test_only_the_owner_can_upgrade_and_pro_launches_cannot_upgrade_again(): void
    {
        $free = $this->product('Free App');
        $pro = $this->product('Pro App', ['plan' => 'pro']);

        $this->actingAs(User::factory()->create())->post(route('launch.upgrade', $free))->assertForbidden();
        $this->actingAs($pro->user)->post(route('launch.upgrade', $pro))->assertForbidden();
        $this->assertSame(0, Payment::count());
    }

    public function test_homepage_banner_rotates_up_to_three_featured_apps_with_the_ribbon(): void
    {
        foreach (['One', 'Two', 'Three', 'Four'] as $name) {
            $this->product("Featured {$name}", ['plan' => 'pro', 'featured_until' => now()->addDays(3)]);
        }

        $html = $this->get('/')->assertOk()->assertSee('spotlight-ribbon', false)->getContent();
        $banner = str($html)->after('spotlight-featured')->before('</article>');

        $this->assertSame(3, substr_count($banner, 'data-slide'));
    }
}
