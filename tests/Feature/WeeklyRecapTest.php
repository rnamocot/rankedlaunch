<?php

namespace Tests\Feature;

use App\Mail\WeeklyNewsletter;
use App\Models\Product;
use App\Models\User;
use App\Services\Blog;
use App\Services\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyRecapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00'); // Wednesday
    }

    private function launch(string $name, int $votes, string $date): Product
    {
        return Product::create([
            'user_id' => User::factory()->create()->id, 'name' => $name, 'slug' => str($name)->slug()->value(), 'url' => 'https://acme.test',
            'tagline' => 'Does things', 'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => $date, 'votes_count' => $votes,
        ]);
    }

    public function test_a_finished_week_gets_a_recap_ranked_by_upvotes(): void
    {
        $this->launch('Second', 2, '2026-12-14');
        $this->launch('First', 7, '2026-12-20');
        $this->launch('Quiet', 0, '2026-12-16');
        $this->launch('Next week', 99, '2026-12-21');
        $url = '/blog/weekly/2026-12-14';

        $this->get($url)->assertOk()->assertSee('Top launches of the week: Dec 14 to 20, 2026')
            ->assertSeeInOrder(['1. First', '2. Second', 'Quiet'])->assertDontSee('3. Quiet')->assertDontSee('Next week');
        foreach (['/blog', '/sitemap.xml', '/llms.txt'] as $page) {
            $this->get($page)->assertOk()->assertSee($url, false);
        }
        $this->get('/og/week/2026-12-14.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_a_week_without_votes_never_claims_top_launches(): void
    {
        foreach (['A', 'B', 'C'] as $name) {
            $this->launch($name, 0, '2026-12-15');
        }

        $this->get('/blog/weekly/2026-12-14')->assertOk()->assertSee('3 new apps launched this week: Dec 14 to 20, 2026')
            ->assertDontSee('Top launches of the week:')->assertDontSee('See the most upvoted');
        $this->get('/blog')->assertSee('See what makers shipped.')->assertDontSee('starting with the most upvoted');

        $mail = new WeeklyNewsletter(app(Newsletter::class)->issue(today()->startOfWeek()), 'https://example.com');
        $mail->assertSeeInHtml('New apps from last week')->assertDontSeeInHtml('ranked by upvotes')->assertSeeInText('New apps from last week');
    }

    public function test_unfinished_quiet_and_invalid_weeks_are_not_found(): void
    {
        foreach (['A', 'B', 'C'] as $name) {
            $this->launch($name, 1, '2026-12-22');
        }
        $this->launch('Alone', 1, '2026-12-15');

        foreach (['2026-12-21', '2026-12-14', '2026-12-15', '2026-13-45'] as $date) {
            $this->get("/blog/weekly/{$date}")->assertNotFound();
        }
        $this->get('/blog')->assertDontSee('Weekly top launches');
    }

    public function test_scheduled_guides_are_admin_only_until_their_day(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $scheduled = app(Blog::class)->scheduled();
        $this->assertCount(4, $scheduled);

        foreach ($scheduled as $post) {
            $this->assertFileExists(public_path('images/blog/'.$post['slug'].'.webp'));
            $this->get($post['url'])->assertNotFound();
        }
        $this->get('/blog')->assertDontSee($scheduled[0]['title']);
        $this->get('/sitemap.xml')->assertDontSee($scheduled[0]['url'], false);

        $this->actingAs($admin)->get('/blog')->assertSee('Scheduled guides');
        foreach ($scheduled as $post) {
            $this->get($post['url'])->assertOk()->assertSee('Only you can see this')->assertSee('noindex', false);
        }

        $this->travelTo('2026-12-28 13:00:00');
        auth()->logout();
        $this->get($scheduled[0]['url'])->assertOk()->assertDontSee('Only you can see this');
        $this->get($scheduled[1]['url'])->assertNotFound();
        $this->assertSame($scheduled[0]['slug'], app(Newsletter::class)->issue(today())['guide']['slug']);
    }
}
