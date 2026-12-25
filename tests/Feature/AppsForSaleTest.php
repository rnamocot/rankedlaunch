<?php

namespace Tests\Feature;

use App\Mail\SaleInquiryEmail;
use App\Models\Product;
use App\Models\SaleInquiry;
use App\Models\SaleListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AppsForSaleTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['price' => 12000, 'monthly_revenue' => 500, 'includes' => ['code', 'domain'], 'notes' => 'Selling because I started a new job. Built with Laravel, costs $20 a month.'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => User::factory()->create()->id, 'name' => 'Acme', 'slug' => 'acme', 'url' => 'https://acme.com', 'tagline' => 't',
            'description' => str_repeat('x', 50), 'status' => 'approved', 'plan' => 'pro', 'launch_date' => today()->subDay(),
        ]);
    }

    private function forSale(array $attributes = []): Product
    {
        $product = $this->product($attributes);
        SaleListing::create(self::FORM + ['product_id' => $product->id]);

        return $product;
    }

    public function test_a_pro_maker_lists_an_app_and_marks_it_sold(): void
    {
        $product = $this->product();
        $this->get('/for-sale')->assertSee('No apps for sale right now');

        $this->actingAs($product->user)->post('/dashboard/acme/sale', self::FORM)->assertRedirect('/dashboard/acme#sell');

        $this->get('/for-sale')->assertSee('Acme')->assertSee('$12,000')->assertSee('source code, domain name');
        $this->get('/apps/acme')->assertSee('For sale by its maker')->assertSee('2× yearly revenue')->assertSee('Manage listing');

        $this->post('/dashboard/acme/sale/sold');
        $this->get('/for-sale')->assertDontSee('$12,000');
        $this->get('/apps/acme')->assertOk()->assertDontSee('For sale by its maker');
    }

    public function test_free_apps_are_offered_pro_instead_and_other_people_cannot_list(): void
    {
        $free = $this->product(['plan' => 'free']);

        $this->actingAs($free->user)->get('/dashboard/acme')->assertSee('Ready to move on? Sell Acme')->assertDontSee('Create listing');
        $this->post('/dashboard/acme/sale', self::FORM)->assertForbidden();

        $this->product(['slug' => 'other']);
        $this->post('/dashboard/other/sale', self::FORM)->assertForbidden();
        $this->assertSame(0, SaleListing::count());
    }

    public function test_a_listing_disappears_when_pro_is_refunded_or_the_maker_is_banned(): void
    {
        $product = $this->forSale();
        $this->assertSame(1, SaleListing::open()->count());

        $product->update(['plan' => 'free']);
        $this->assertSame(0, SaleListing::open()->count());
        $this->get('/apps/acme')->assertDontSee('For sale by its maker');

        $product->update(['plan' => 'pro']);
        $product->user->forceFill(['banned_at' => now()])->save();
        $this->assertSame(0, SaleListing::open()->count());
    }

    public function test_a_buyer_messages_the_seller_once_a_day(): void
    {
        $product = $this->forSale();
        $buyer = User::factory()->create(['name' => 'Bea Buyer']);
        $message = ['offer' => 9000, 'message' => 'Hi, I run three small apps. Can you share analytics?'];

        $this->actingAs($buyer)->post('/apps/acme/inquiries', $message)->assertSessionHas('status');
        $this->post('/apps/acme/inquiries', $message)->assertSessionHasErrorsIn('inquiry', 'message');

        $this->assertSame(1, SaleInquiry::count());
        Mail::assertSent(SaleInquiryEmail::class, 1);
        Mail::assertSent(SaleInquiryEmail::class, function (SaleInquiryEmail $mail) use ($product, $buyer) {
            $mail->assertSeeInHtml('$9,000')->assertSeeInHtml('three small apps')->assertSeeInText('escrow');

            return $mail->hasTo($product->user->email) && $mail->hasReplyTo($buyer->email);
        });
        $this->actingAs($product->user)->get('/dashboard/acme')->assertSee('Bea Buyer')->assertSee('$9,000');
        $this->assertSame('Bea Buyer is interested in buying Acme', $product->user->notifications()->first()->data['message']);
    }

    public function test_guests_sign_in_first_and_return_to_the_listing(): void
    {
        $this->forSale();
        $user = User::factory()->create();

        $this->get('/apps/acme')->assertSee('Message the seller')->assertDontSee('Send message');
        $this->get('/apps/acme/contact-seller')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/apps/acme/contact-seller');
        $this->get('/apps/acme/contact-seller')->assertRedirect('/apps/acme#for-sale');
        $this->get('/apps/acme')->assertSee('Send message');
    }

    public function test_nobody_can_message_about_an_app_that_is_not_for_sale(): void
    {
        $this->product();

        $this->actingAs(User::factory()->create())->post('/apps/acme/inquiries', ['message' => 'Would you like to sell this app to me?'])->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_the_menu_and_sitemap_link_only_appears_when_something_is_for_sale(): void
    {
        $this->get('/about')->assertDontSee('Apps for sale');
        $this->get('/sitemap.xml')->assertDontSee('/for-sale');

        $this->forSale();
        cache()->flush();

        $this->get('/about')->assertSee('Apps for sale');
        $this->get('/sitemap.xml')->assertSee('/for-sale');
    }
}
