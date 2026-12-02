<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\TrafficSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaunchAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);

        return Product::create($attributes + [
            'user_id' => User::factory()->create()->id, 'category_id' => $category->id, 'name' => 'Acme',
            'slug' => 'acme', 'url' => 'https://acme.test', 'tagline' => 'Does things',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(), 'plan' => 'free',
        ]);
    }

    public function test_a_product_view_records_its_source_device_and_country(): void
    {
        $product = $this->product();

        $this->withHeaders([
            'Referer' => 'https://www.google.com/search?q=acme',
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148',
            'CF-IPCountry' => 'PH',
        ])->get(route('product', $product))->assertOk();

        $recorded = DB::table('product_traffic')->where('product_id', $product->id)->pluck('value', 'dimension')->all();
        $this->assertEqualsCanonicalizing(['source' => 'Google', 'device' => 'Mobile', 'country' => 'PH'], $recorded);
    }

    public function test_sources_are_named_and_ref_links_win(): void
    {
        $traffic = new TrafficSource;

        $this->assertSame('X', $traffic->source('https://t.co/abc', 'rankedlaunch.com'));
        $this->assertSame('Reddit', $traffic->source('https://old.reddit.com/r/saas', 'rankedlaunch.com'));
        $this->assertSame('Direct', $traffic->source(null, 'rankedlaunch.com'));
        $this->assertSame('RankedLaunch', $traffic->source('https://rankedlaunch.com/', 'rankedlaunch.com'));
        $this->assertSame('someblog.dev', $traffic->source('https://someblog.dev/post', 'rankedlaunch.com'));
        $this->assertSame('Newsletter', $traffic->source('https://mail.example.com', 'rankedlaunch.com', 'newsletter'));
    }

    public function test_pro_launch_hub_shows_analytics_and_free_shows_the_locked_preview(): void
    {
        $pro = $this->product(['plan' => 'pro']);
        DB::table('product_traffic')->insert(['product_id' => $pro->id, 'date' => today()->toDateString(), 'dimension' => 'source', 'value' => 'Hacker News', 'views' => 12]);

        $this->actingAs($pro->user)->get(route('launch.hub', $pro))->assertOk()
            ->assertSee('Click-through rate')->assertSee('Hacker News')->assertDontSee('Unlock with Pro');

        $free = $this->product(['slug' => 'free-one', 'name' => 'Free One']);
        $this->actingAs($free->user)->get(route('launch.hub', $free))->assertOk()
            ->assertSee('Unlock with Pro')->assertDontSee('Click-through rate');
    }
}
