<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProRibbonTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_the_ribbon_except_where_it_would_interrupt(): void
    {
        foreach (['/', '/discover', '/blog'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-pro-ribbon', false);
        }
        foreach (['/pricing', '/login', '/register'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('data-pro-ribbon', false);
        }

        $this->actingAs(User::factory()->create());
        $this->get('/')->assertSee('data-pro-ribbon', false);
        $this->get('/dashboard')->assertOk()->assertDontSee('data-pro-ribbon', false);
    }

    public function test_pro_makers_do_not_see_the_ribbon(): void
    {
        $maker = User::factory()->create();
        Product::create([
            'user_id' => $maker->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://acme.test', 'tagline' => 'Does things',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today()->subDay(), 'plan' => 'pro',
        ]);

        $this->actingAs($maker)->get('/')->assertOk()->assertDontSee('data-pro-ribbon', false);
    }
}
