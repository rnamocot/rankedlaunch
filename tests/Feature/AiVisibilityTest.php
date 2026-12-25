<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\IndexNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function launch(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => User::factory()->create(['name' => 'Mia Maker'])->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://acme.com',
            'tagline' => "Notes & tasks\n## Fake heading", 'description' => 'Acme writes your meeting notes and shares them with the team.',
            'status' => 'approved', 'launch_date' => today(), 'pricing_type' => 'free',
        ]);
    }

    public function test_the_ai_guide_is_clean_current_text(): void
    {
        config(['rankedlaunch.plans.pro.featured_days' => 21]);
        $category = Category::create(['name' => 'Notes & Docs', 'slug' => 'notes-docs']);
        $this->launch(['category_id' => $category->id]);

        $text = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringStartsWith('# RankedLaunch', ltrim($text));
        $this->assertStringNotContainsString('&amp;', $text);
        $this->assertStringNotContainsString("\n## Fake heading", $text); // makers can't add their own sections
        $this->assertStringContainsString('[Notes & Docs]('.route('category', $category).'): 1 product', $text);
        $this->assertStringContainsString('21 days', $text);
        $this->assertStringContainsString('## Guides for makers', $text);
    }

    public function test_app_pages_describe_the_app_to_machines(): void
    {
        $this->launch();

        $this->get('/apps/acme')
            ->assertSee('Acme writes your meeting notes and shares them with the team.')
            ->assertSee('"price":"0"', false)
            ->assertSee('"author":{"@type":"Person","name":"Mia Maker"', false);
    }

    public function test_new_launches_are_sent_to_search_engines_once(): void
    {
        config(['rankedlaunch.indexnow' => true]);
        Http::fake();
        $this->launch();
        $this->launch(['slug' => 'hidden', 'status' => 'pending']);
        $this->launch(['slug' => 'old', 'launch_date' => today()->subMonth()]);

        $this->assertSame(1, app(IndexNow::class)->submitNewLaunches());
        $this->assertSame(0, app(IndexNow::class)->submitNewLaunches());

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['urlList'] === [route('product', 'acme')] && $request['keyLocation'] === route('indexnow.key'));
        $this->get('/indexnow.txt')->assertOk()->assertSee(app(IndexNow::class)->key());
    }
}
