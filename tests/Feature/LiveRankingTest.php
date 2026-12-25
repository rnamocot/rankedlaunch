<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LiveRankingTest extends TestCase
{
    use RefreshDatabase;

    private function launch(string $name, int $votes): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);

        return Product::create([
            'user_id' => User::factory()->create()->id, 'category_id' => $cat->id, 'name' => $name,
            'slug' => str($name)->slug(), 'url' => 'https://x.test', 'tagline' => "$name tagline",
            'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(), 'votes_count' => $votes,
        ]);
    }

    public function test_banner_uses_real_launches_when_there_are_enough(): void
    {
        $this->launch('Alpha', 5);
        $this->launch('Beta', 9);
        $this->launch('Gamma', 1);

        $this->get('/')->assertOk()
            ->assertSee('data-rank-live', false)
            ->assertSee('Top launches')->assertSee('This week')
            ->assertDontSee('How ranking works')
            ->assertSeeInOrder(['Beta', 'Alpha', 'Gamma']);
    }

    public function test_banner_opens_on_recent_real_launches_when_today_is_empty(): void
    {
        $this->launch('Alpha', 5)->update(['launch_date' => today()->subDays(8)]);

        $this->get('/')->assertOk()
            ->assertSee('data-rank-live', false)
            ->assertSee('No launches yet today')
            ->assertSee('Recent')->assertSee('Alpha')
            ->assertDontSee('How ranking works');
    }

    public function test_homepage_lists_all_apps_including_listings_when_nothing_launched_today(): void
    {
        $this->launch('OldLaunch', 3)->update(['launch_date' => today()->subDays(20)]);
        $this->launch('ShowHnThing', 0)->update(['source' => 'hn', 'source_id' => '7', 'launch_date' => today()->subDays(2)]);
        $this->launch('NextWeek', 0)->update(['launch_date' => today()->addWeek()]);

        $this->get('/')->assertOk()
            ->assertSee('No launches today yet')
            ->assertSeeInOrder(['All apps', 'ShowHnThing', 'OldLaunch'])
            ->assertSee('Browse all 2');
    }

    public function test_featured_spot_rotates_featured_apps_or_offers_the_open_spot(): void
    {
        $this->get('/')->assertOk()->assertSee('data-featured-spot', false)->assertSee('Your app here');

        $this->launch('Sponsored One', 1)->update(['featured_until' => now()->addDays(3), 'launch_date' => today()->subDay()]);
        $this->launch('Sponsored Two', 1)->update(['featured_until' => now()->addDays(3), 'launch_date' => today()->subDays(2)]);
        $this->launch('Expired', 1)->update(['featured_until' => now()->subDay()]);

        $this->get('/')->assertOk()
            ->assertDontSee('Your app here')
            ->assertSee('Show Sponsored One')->assertSee('Show Sponsored Two')
            ->assertDontSee('Show Expired');
    }

    public function test_top_charts_split_launches_into_this_week_and_this_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18 12:00')); // a Wednesday
        $this->launch('WeekApp', 3)->update(['launch_date' => today()->subDay()]);
        $this->launch('MonthApp', 7)->update(['launch_date' => Carbon::parse('2026-11-03')]);
        $this->launch('OldApp', 50)->update(['launch_date' => Carbon::parse('2026-10-20')]);

        $html = $this->get('/')->assertOk()->getContent();
        $week = str($html)->after('data-seg-panel="week"')->before('data-seg-panel="month"');
        $month = str($html)->after('data-seg-panel="month"')->before('Full monthly rankings');

        $this->assertStringContainsString('WeekApp', $week);
        $this->assertStringNotContainsString('MonthApp', $week);
        $this->assertTrue(str($month)->contains('MonthApp') && str($month)->contains('WeekApp'));
        $this->assertStringNotContainsString('OldApp', $month);
    }

    public function test_banner_is_an_honestly_labelled_demo_before_any_launch_exists(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('How ranking works')
            ->assertDontSee('data-rank-live', false);
    }

    public function test_worth_a_look_gives_every_quiet_launch_a_turn(): void
    {
        foreach (range(1, 5) as $i) {
            $this->launch("Quiet{$i}", 0)->forceFill(['launch_date' => today()->subDays(3), 'views_count' => $i])->save();
        }
        $this->launch('Listing', 0)->update(['launch_date' => today()->subDay(), 'source' => 'hn', 'source_id' => '1']);

        $start = Carbon::parse('2026-11-18 12:00');
        $seen = collect(range(0, 4))->flatMap(fn (int $turn) => Product::worthALook(2, $start->copy()->addMinutes($turn * 10))->pluck('name'));

        $this->assertEqualsCanonicalizing(['Quiet1', 'Quiet2', 'Quiet3', 'Quiet4', 'Quiet5'], $seen->unique()->values()->all());
        $this->get('/')->assertOk()->assertSee('Worth a look');
    }

    public function test_live_feed_is_ranked_and_reflects_new_votes(): void
    {
        $a = $this->launch('Alpha', 5);
        $this->launch('Beta', 9);

        $this->getJson('/live/today.json')->assertOk()
            ->assertJsonPath('top.0.name', 'Beta')
            ->assertJsonPath('top.1.name', 'Alpha');

        $a->update(['votes_count' => 12]);
        Cache::forget('live-today');

        $this->getJson('/live/today.json')->assertJsonPath('top.0.name', 'Alpha')->assertJsonPath('top.0.votes', 12);
    }
}
