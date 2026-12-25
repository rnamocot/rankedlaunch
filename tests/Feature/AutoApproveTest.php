<?php

namespace Tests\Feature;

use App\Mail\LaunchEmail;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\SiteFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AutoApproveTest extends TestCase
{
    use RefreshDatabase;

    private const GOOD_PAGE = '<html><head><title>Acme Notes</title><meta name="description" content="Notes that write themselves while you work with your team."></head><body>Try it today</body></html>';

    protected function setUp(): void
    {
        parent::setUp();
        config(['rankedlaunch.auto_approve' => true]);
        Mail::fake();
        Storage::fake('public');
        Storage::disk('public')->put('logos/acme.png', 'png');
        $this->resolveTo('93.184.215.14');
    }

    private function resolveTo(string $ip): void
    {
        $this->partialMock(SiteFetcher::class, fn ($mock) => $mock->shouldAllowMockingProtectedMethods()->shouldReceive('addresses')->andReturn([$ip]));
    }

    private function product(array $attributes = [], ?User $maker = null): Product
    {
        return Product::create([
            'user_id' => ($maker ?? User::factory()->create())->id, 'name' => 'Acme Notes', 'slug' => Product::uniqueSlug('Acme Notes'), 'url' => 'https://acme.com',
            'tagline' => 'Notes that write themselves', 'logo' => 'logos/acme.png', 'status' => 'draft',
            'description' => 'Acme Notes listens to your meetings, writes clear summaries and shares action items with everyone on the team.',
            ...$attributes,
        ]);
    }

    private function book(Product $product): Product
    {
        $this->actingAs($product->user)->post("/submit/{$product->slug}/launch", ['plan' => 'free', 'when' => 'now'])->assertRedirect("/dashboard/{$product->slug}");

        return $product->refresh();
    }

    public function test_a_good_listing_goes_live_without_waiting(): void
    {
        Http::fake(['acme.com' => Http::response(self::GOOD_PAGE)]);

        $product = $this->book($this->product());

        $this->assertNull($product->review_notes);
        $this->assertTrue($product->isLive());
        $this->assertNotNull($product->auto_approved_at);
        Mail::assertSent(LaunchEmail::class, 1);
        Mail::assertSent(LaunchEmail::class, fn (LaunchEmail $mail) => $mail->type === 'approved');
        $this->assertDatabaseHas('activity_logs', ['type' => 'review', 'message' => 'Acme Notes approved automatically']);
    }

    /** @return array<string, array{array<string, mixed>, string, int, string}> */
    public static function doubtfulListings(): array
    {
        return [
            'site down' => [[], self::GOOD_PAGE, 500, 'Website answered with error 500'],
            'parked domain' => [[], '<title>acme.com</title><p>This domain is for sale. Contact us today to make an offer on it.</p>', 200, 'Website looks unfinished or parked (“domain is for sale”)'],
            'adult website' => [[], '<title>Acme Notes</title><p>The best free porn videos on the internet, updated every single day.</p>', 200, 'Website mentions “porn”'],
            'someone else’s website' => [[], '<title>Example Bakery</title><p>Fresh bread and cakes every morning, delivered to your home.</p>', 200, 'Website doesn’t mention the app’s name'],
            'spam words in listing' => [['tagline' => 'Best online casino bonuses'], self::GOOD_PAGE, 200, 'Listing mentions “casino”'],
            'thin description' => [['description' => 'A great product. A great product. A great product. A great product. A great product. A great product.'], self::GOOD_PAGE, 200, 'Description is very short'],
            'missing logo' => [['logo' => 'logos/gone.png'], self::GOOD_PAGE, 200, 'No logo'],
        ];
    }

    #[DataProvider('doubtfulListings')]
    public function test_a_doubtful_listing_waits_with_the_reason(array $attributes, string $html, int $status, string $reason): void
    {
        Http::fake(['*' => Http::response($html, $status)]);
        $product = $this->book($this->product(['url' => $reason === 'Website doesn’t mention the app’s name' ? 'https://bakery.com' : 'https://acme.com', ...$attributes]));

        $this->assertSame('pending', $product->status);
        $this->assertContains($reason, $product->review_notes);
        Mail::assertSent(LaunchEmail::class, fn (LaunchEmail $mail) => $mail->type === 'booked');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/products?status=pending')->assertSee($reason);
        $this->get("/admin/products/{$product->slug}/edit")->assertSee('Why it’s waiting for you')->assertSee($reason);
    }

    public function test_duplicates_wait(): void
    {
        Http::fake(['*' => Http::response(self::GOOD_PAGE)]);
        $this->product(['name' => 'Original', 'slug' => 'original', 'url' => 'http://www.acme.com/?utm_source=x', 'status' => 'approved', 'launch_date' => today()]);

        $this->assertSame(['Same website as Original'], $this->book($this->product())->review_notes);
    }

    public function test_unconfirmed_makers_get_one_automatic_approval_a_week(): void
    {
        Http::fake(['*' => Http::response(self::GOOD_PAGE)]);
        $maker = User::factory()->unverified()->create();

        $this->assertTrue($this->book($this->product(maker: $maker))->isLive());
        $this->assertSame(
            ['Maker already had 1 listing approved automatically this week (email not confirmed)'],
            $this->book($this->product(['url' => 'https://acme.com/second'], $maker))->review_notes,
        );
    }

    public function test_never_opens_private_addresses_even_after_a_redirect(): void
    {
        $this->resolveTo('127.0.0.1');
        Http::fake(['*' => Http::response(self::GOOD_PAGE)]);
        $this->assertContains('Website couldn’t be opened', $this->book($this->product())->review_notes);
        Http::assertNothingSent();

        $this->partialMock(SiteFetcher::class, fn ($mock) => $mock->shouldAllowMockingProtectedMethods()
            ->shouldReceive('addresses')->andReturnUsing(fn (string $host) => [$host === 'good.com' ? '93.184.215.14' : '169.254.169.254']));
        Http::swap(new Factory);
        Http::fake(['good.com' => Http::response('', 302, ['Location' => 'http://metadata.internal/']), '*' => Http::response(self::GOOD_PAGE)]);
        $this->assertNull(app(SiteFetcher::class)->get('https://good.com'));
        Http::assertSentCount(1);
    }

    public function test_editing_an_auto_approved_listing_checks_it_again(): void
    {
        Http::fake(['acme.com' => Http::response(self::GOOD_PAGE), '*' => Http::response('', 404)]);
        $product = $this->product(['status' => 'pending', 'launch_date' => today()->addDays(3)]);
        $product->forceFill(['status' => 'approved', 'auto_approved_at' => now()])->save();
        $edit = [
            'name' => 'Acme Notes', 'tagline' => 'Even better notes', 'description' => $product->description, 'pricing_type' => 'free',
            'category_id' => Category::create(['name' => 'Productivity', 'slug' => 'productivity'])->id,
        ];

        $this->actingAs($product->user)->put("/submit/{$product->slug}", [...$edit, 'url' => 'https://acme.com'])->assertRedirect('/dashboard');
        $this->assertSame('approved', $product->refresh()->status);
        Mail::assertNothingSent(); // they already know it's approved

        $this->put("/submit/{$product->slug}", [...$edit, 'url' => 'https://swapped.com'])->assertRedirect('/dashboard');
        $this->assertSame('pending', $product->refresh()->status);
        $this->assertContains('Website answered with error 404', $product->review_notes);
    }

    public function test_admin_sees_a_count_and_list_of_auto_approved_apps(): void
    {
        $this->product(['name' => 'Auto App', 'slug' => 'auto-app', 'status' => 'approved', 'launch_date' => today()])->forceFill(['auto_approved_at' => now()->subHour()])->save();
        $this->product(['name' => 'Manual App', 'slug' => 'manual-app', 'status' => 'approved', 'launch_date' => today()]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')->assertSee('1 approved automatically')->assertSee('title="1 new automatic approvals"', false);
        $this->get('/admin/auto-approved')->assertOk()->assertSee('Auto App')->assertDontSee('Manual App');
        $this->get('/admin')->assertDontSee('new automatic approvals"', false); // opening the list clears the count

        $this->post('/admin/products/auto-app/reject', ['reason' => 'Not a real product']);
        $this->get('/admin/auto-approved')->assertSee('Nothing has been approved automatically yet.');
    }

    public function test_switching_it_off_sends_everything_to_the_queue(): void
    {
        config(['rankedlaunch.auto_approve' => false]);
        Http::fake();

        $this->assertSame('pending', $this->book($this->product())->status);
        Http::assertNothingSent();
    }
}
