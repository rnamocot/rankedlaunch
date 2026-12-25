<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteTrafficTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36';

    private function arrive(array $body, string $agent = self::BROWSER): void
    {
        $this->withHeader('User-Agent', $agent)->postJson('/presence', $body)->assertOk();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_a_visit_is_counted_once_with_its_source_linking_page_and_landing_page(): void
    {
        $this->arrive(['path' => '/apps/acme', 'referrer' => 'https://directory.example/launch-sites/?user=42', 'ref' => null]);
        $this->arrive(['path' => '/pricing', 'referrer' => url('/apps/acme'), 'ref' => null]);

        $this->assertSame(1, DB::table('site_traffic')->count());
        $this->assertDatabaseHas('site_traffic', [
            'source' => 'directory.example', 'referrer' => 'directory.example/launch-sites', 'landing' => '/apps/acme', 'visits' => 1,
        ]);
    }

    public function test_repeat_visits_from_one_source_add_up(): void
    {
        $this->arrive(['path' => '/', 'referrer' => 'https://t.co/abc']);
        $this->flushSession();
        $this->arrive(['path' => '/', 'referrer' => 'https://t.co/abc']);

        $this->assertDatabaseHas('site_traffic', ['source' => 'X', 'visits' => 2]);
    }

    public function test_bots_admins_internal_clicks_and_plain_check_ins_are_not_counted(): void
    {
        $this->arrive(['path' => '/'], 'Googlebot/2.1');
        $this->arrive([]);
        $this->arrive(['path' => ['/'], 'referrer' => ['x']]);
        $this->arrive(['path' => '/', 'referrer' => url('/pricing')]);
        $this->flushSession();
        $this->actingAs($this->admin());
        $this->arrive(['path' => '/']);

        $this->assertDatabaseCount('site_traffic', 0);
    }

    public function test_password_reset_tokens_are_never_stored(): void
    {
        $this->arrive(['path' => '/reset-password/secret-token', 'referrer' => '']);

        $this->assertDatabaseHas('site_traffic', ['landing' => '/reset-password', 'source' => 'Direct']);
    }

    public function test_analytics_periods_only_show_their_own_days(): void
    {
        $category = Category::firstOrCreate(['slug' => 'ai'], ['name' => 'AI']);
        $product = Product::create([
            'user_id' => User::factory()->create()->id, 'category_id' => $category->id, 'name' => 'Acme', 'slug' => 'acme',
            'url' => 'https://acme.test', 'tagline' => 'Does things', 'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => today(),
        ]);

        foreach (['today-site.dev' => 0, 'yesterday-site.dev' => 1, 'week-site.dev' => 5, 'month-site.dev' => 20, 'quarter-site.dev' => 60, 'old-site.dev' => 200] as $source => $daysAgo) {
            $date = today()->subDays($daysAgo)->toDateString();
            DB::table('site_traffic')->insert(['date' => $date, 'source' => $source, 'landing' => '/', 'visits' => 1]);
            DB::table('product_daily_stats')->insert(['product_id' => $product->id, 'date' => $date, 'views' => 1]);
            DB::table('product_traffic')->insert(['product_id' => $product->id, 'date' => $date, 'dimension' => 'source', 'value' => $source, 'views' => 1]);
        }

        $admin = $this->admin();
        $expected = [
            'today' => ['today-site.dev'],
            'yesterday' => ['yesterday-site.dev'],
            '7' => ['today-site.dev', 'yesterday-site.dev', 'week-site.dev'],
            '30' => ['today-site.dev', 'yesterday-site.dev', 'week-site.dev', 'month-site.dev'],
            '90' => ['today-site.dev', 'yesterday-site.dev', 'week-site.dev', 'month-site.dev', 'quarter-site.dev'],
            'all' => ['today-site.dev', 'yesterday-site.dev', 'week-site.dev', 'month-site.dev', 'quarter-site.dev', 'old-site.dev'],
        ];

        foreach ($expected as $period => $sources) {
            $response = $this->actingAs($admin)->get('/admin/analytics?period='.$period)->assertOk();

            $this->assertEqualsCanonicalizing($sources, array_column($response->viewData('traffic')['sources'], 'label'), "period {$period}");
            $this->assertEqualsCanonicalizing($sources, array_keys($response->viewData('appSources')['totals']), "app sources {$period}");
            $this->assertSame(count($sources), (int) $response->viewData('topProducts')->first()->period_views, "views {$period}");
        }
    }
}
