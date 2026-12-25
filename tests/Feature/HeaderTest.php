<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Blog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderTest extends TestCase
{
    use RefreshDatabase;

    private function app(User $maker, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $maker->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://x.test', 'tagline' => 't',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'plan' => 'free', 'launch_date' => today()->subDay(),
        ]);
    }

    public function test_the_account_menu_offers_pro_only_to_makers_who_can_use_it(): void
    {
        $maker = User::factory()->create();
        $this->actingAs($maker)->get('/about')->assertSee('Sign out')->assertDontSee('Upgrade to Pro')->assertDontSee('admin.index');

        $product = $this->app($maker);
        $this->get('/about')->assertSee('Upgrade to Pro')->assertDontSee('Finish payment');

        Payment::create(['user_id' => $maker->id, 'product_id' => $product->id, 'plan' => 'pro', 'amount' => 2000, 'provider' => 'paypal', 'status' => 'pending']);
        $this->get('/about')->assertSee('Finish payment')->assertDontSee('Upgrade to Pro');
    }

    public function test_the_countdown_only_shows_on_days_with_launches(): void
    {
        $maker = User::factory()->create();
        $this->app($maker);
        $this->get('/about')->assertDontSee('live today');

        $this->app($maker, ['slug' => 'today', 'launch_date' => today()]);
        cache()->flush();
        $this->get('/about')->assertSee('1 live today');
    }

    public function test_surprise_me_opens_a_live_app(): void
    {
        $this->get('/surprise')->assertRedirect('/discover');

        $this->app(User::factory()->create());
        $this->app(User::factory()->create(), ['slug' => 'hidden', 'status' => 'pending']);
        $this->get('/surprise')->assertRedirect('/apps/acme');
    }

    public function test_the_homepage_features_a_different_guide_each_day(): void
    {
        $first = app(Blog::class)->featured()->first();
        $this->get('/')->assertSee('Featured guide')->assertSee($first['title']);

        $this->travel(1)->days();
        $this->assertNotSame($first['slug'], app(Blog::class)->featured()->first()['slug']);
    }
}
