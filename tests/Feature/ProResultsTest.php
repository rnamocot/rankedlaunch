<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\Payments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProResultsTest extends TestCase
{
    use RefreshDatabase;

    private function app(array $attributes = []): Product
    {
        $product = Product::create([
            'user_id' => User::factory()->create(['name' => 'Mia Maker'])->id, 'name' => 'Acme', 'slug' => $attributes['slug'] ?? 'acme', 'url' => 'https://acme.test',
            'tagline' => 'Does things', 'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today()->subWeek(), 'plan' => $attributes['plan'] ?? 'pro',
        ]);
        $product->forceFill($attributes + ['views_count' => 480, 'clicks_count' => 61])->save();

        return $product;
    }

    public function test_results_show_only_with_the_makers_permission(): void
    {
        $this->assertTrue(app(Payments::class)->available());
        $app = $this->app();
        $this->get('/')->assertOk()->assertDontSee('Real results from a Pro launch');

        cache()->flush();
        $this->actingAs($app->user)->post('/dashboard/acme/showcase', ['share' => 1])->assertRedirect();
        $this->get('/')->assertSee('Acme got 61 visits to its website.')->assertSee('By Mia Maker');
        $this->get('/pricing')->assertSee('Acme got 61 visits to its website.');

        $this->post('/dashboard/acme/showcase', ['share' => 0]);
        $this->get('/')->assertDontSee('Real results from a Pro launch'); // right away, despite the cache
    }

    public function test_small_numbers_and_free_apps_never_show(): void
    {
        $this->app(['showcase_results' => true, 'clicks_count' => 3]);
        $free = $this->app(['showcase_results' => true, 'plan' => 'free', 'slug' => 'free-app']);

        $this->get('/')->assertDontSee('Real results from a Pro launch');
        $this->actingAs($free->user)->post('/dashboard/free-app/showcase', ['share' => 1])->assertForbidden();
    }

    public function test_only_the_owner_can_share_results(): void
    {
        $app = $this->app();

        $status = $this->actingAs(User::factory()->create())->post('/dashboard/acme/showcase', ['share' => 1])->status();

        $this->assertContains($status, [403, 404]);
        $this->assertFalse($app->fresh()->showcase_results);
    }
}
