<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Awards;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwardsTest extends TestCase
{
    use RefreshDatabase;

    private function launch(string $name, int $votes, string $date): Product
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);

        return Product::create([
            'user_id' => User::factory()->create()->id, 'category_id' => $category->id, 'name' => $name,
            'slug' => str($name)->slug(), 'url' => 'https://'.str($name)->slug().'.test', 'tagline' => 'Does things',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => $date, 'votes_count' => $votes,
        ]);
    }

    public function test_finished_periods_award_the_top_five_best_award_first(): void
    {
        $day = today()->subWeek()->startOfWeek()->addDay()->toDateString();
        $winner = $this->launch('Winner', 50, $day);
        $second = $this->launch('Second', 30, $day);
        $today = $this->launch('Still Running', 99, today()->toDateString());

        $labels = array_column($winner->awards(), 'label');
        $this->assertContains('#1 Product of the Week', $labels);
        $this->assertContains('#1 Product of the Day', $labels);
        // Best award comes first: Year > Month > Week > Day.
        $order = array_flip(Awards::PERIODS);
        $periods = array_column($winner->awards(), 'period');
        $this->assertSame($periods, collect($periods)->sortBy(fn ($p) => $order[$p])->values()->all());
        $this->assertContains('#2 Week', array_column($second->awards(), 'short'));
        $this->assertNull($today->fresh()->award());
    }

    public function test_a_launch_without_upvotes_wins_nothing(): void
    {
        $day = today()->subWeek()->toDateString();
        $quiet = $this->launch('Quiet App', 0, $day);
        $this->assertSame([], $quiet->awards());

        $voted = $this->launch('Voted App', 1, today()->subWeeks(3)->toDateString());
        $this->assertContains('#1 Day', array_column($voted->awards(), 'short'));
    }

    public function test_winners_page_and_award_ribbons_render(): void
    {
        $winner = $this->launch('Ribbon App', 40, today()->subWeek()->toDateString());

        $this->get(route('winners'))->assertOk()->assertSee('Last week')->assertSee('Ribbon App')->assertSee('award-ribbon', false);
        $this->get(route('product', $winner))->assertOk()->assertSee('award-ribbon', false)->assertSee('Awards');
        $this->get('/')->assertOk()->assertSee('Last week’s winners');
        $this->assertSame([], app(Awards::class)->all($this->launch('Draft', 5, today()->addDay()->toDateString())));
    }
}
