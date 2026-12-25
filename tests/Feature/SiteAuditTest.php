<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\Heartbeat;
use App\Services\SiteFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SiteAuditTest extends TestCase
{
    use RefreshDatabase;

    private const POOR_PAGE = '<html><head><title>Acme</title></head><body><p>Loading</p><img src="a.png"></body></html>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->partialMock(SiteFetcher::class, fn ($mock) => $mock->shouldAllowMockingProtectedMethods()->shouldReceive('addresses')->andReturn(['93.184.215.14']));
    }

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => User::factory()->create()->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://acme.com', 'tagline' => 't',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'plan' => 'free', 'launch_date' => today()->subDay(),
        ]);
    }

    private function goodPage(): string
    {
        return '<!DOCTYPE html><html lang="en"><head><title>Acme Notes for busy teams</title><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="description" content="Notes that write themselves while you work with your team, every day."><link rel="canonical" href="https://acme.com">'
            .'<meta property="og:title" content="Acme"><meta property="og:image" content="https://acme.com/og.png"><meta name="twitter:card" content="summary_large_image">'
            .'<link rel="shortcut icon" href="/f.ico"><script type="application/ld+json">{}</script><script src="/a.js" defer></script></head>'
            .'<body><h1>Notes</h1><p>'.str_repeat('Useful words here. ', 60).'</p><img src="a.png" alt=""></body></html>';
    }

    public function test_free_makers_see_their_score_and_top_three_problems_only(): void
    {
        Http::fake(['acme.com' => Http::response(self::POOR_PAGE), '*' => Http::response('', 404)]);
        $product = $this->product();

        $this->actingAs($product->user)->get('/dashboard/acme')->assertSee('Check my website');
        $this->post('/dashboard/acme/audit')->assertRedirect('/dashboard/acme#audit');

        // Weights 10, 10, 10 first; the canonical link (4) stays locked and never reaches the page.
        $this->get('/dashboard/acme')
            ->assertSee('Fix these first')->assertSee('Page description')->assertSee('Share image')->assertSee('Fits phone screens')
            ->assertSee('more problems found')->assertDontSee('Preferred address');

        // Free makers wait a week for the next check.
        $this->post('/dashboard/acme/audit')->assertSessionHasErrors('audit');
        $this->travel(7)->days();
        $this->post('/dashboard/acme/audit')->assertSessionHasNoErrors();
    }

    public function test_pro_makers_see_everything_and_can_check_again_after_fixing(): void
    {
        $pages = Http::sequence()->push(self::POOR_PAGE)->push($this->goodPage());
        Http::fake(['acme.com' => $pages, 'acme.com/sitemap.xml' => Http::response('<urlset></urlset>'), '*' => Http::response("User-agent: *\nDisallow: /admin")]);
        $product = $this->product(['plan' => 'pro']);

        $this->actingAs($product->user)->post('/dashboard/acme/audit');
        $first = $product->refresh()->audit['score'];
        $this->get('/dashboard/acme')->assertSee('Preferred address')->assertDontSee('Unlock the full audit');

        $this->post('/dashboard/acme/audit')->assertSessionHasNoErrors();
        $audit = $product->refresh()->audit;
        $this->assertSame([], array_column(array_filter($audit['checks'], fn ($check) => $check['status'] !== 'pass'), 'name'));
        $this->assertSame([100, $first], [$audit['score'], $audit['previous']]);
        $this->get('/dashboard/acme')->assertSee('Nothing to fix')->assertSee('since last check');
    }

    public function test_pages_hidden_from_google_are_flagged(): void
    {
        Http::fake(['acme.com' => Http::response($this->goodPage()), '*' => Http::response("User-agent: Bad\nUser-agent: *\nDisallow: / # all")]);
        $product = $this->product();

        $this->actingAs($product->user)->post('/dashboard/acme/audit');

        $this->get('/dashboard/acme')->assertSee('Your robots.txt blocks every search engine.');
    }

    public function test_a_site_that_is_down_explains_itself_and_does_not_use_up_the_free_check(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $product = $this->product();

        $this->actingAs($product->user)->post('/dashboard/acme/audit')->assertSessionHasErrors('audit');
        $this->assertNull($product->refresh()->audited_at);
    }

    public function test_only_the_owner_can_run_an_audit(): void
    {
        Http::fake();
        $this->product();

        $this->actingAs(User::factory()->create())->post('/dashboard/acme/audit')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_the_hourly_job_record_survives_a_deploy_and_notices_when_it_stops(): void
    {
        $this->assertFalse(app(Heartbeat::class)->healthy());

        $this->artisan('launches:send-emails');
        Artisan::call('cache:clear');
        $this->assertTrue(app(Heartbeat::class)->healthy());

        $this->travel(3)->hours();
        $this->assertFalse(app(Heartbeat::class)->healthy());
    }
}
