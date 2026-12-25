<?php

namespace Tests\Feature;

use App\Mail\WeeklyNewsletter;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-21 08:00:00'); // a Monday
        Subscriber::create(['email' => 'fan@example.com']);
        Subscriber::create(['email' => 'gone@example.com', 'unsubscribed_at' => now()]);
        foreach ([['Popular', 9, '2026-12-16'], ['Quiet & Co', 0, '2026-12-20'], ['Middle', 4, '2026-12-14']] as [$name, $votes, $date]) {
            $this->launch($name, $votes, $date);
        }
    }

    private function launch(string $name, int $votes, string $date, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => User::factory()->create()->id, 'name' => $name, 'slug' => str($name)->slug()->value(), 'url' => 'https://acme.test',
            'tagline' => 'Does things', 'description' => str_repeat('x', 50), 'status' => 'approved', 'launch_date' => $date, 'votes_count' => $votes,
        ]);
    }

    public function test_it_goes_out_once_on_monday_afternoon_to_active_subscribers(): void
    {
        Mail::fake();
        $this->launch('Too old', 50, '2026-12-13');
        $this->launch('Today', 50, '2026-12-21');
        $this->launch('Hidden', 50, '2026-12-17', ['status' => 'pending']);

        $this->artisan('launches:send-emails');
        Mail::assertNotSent(WeeklyNewsletter::class); // still morning

        $this->travelTo('2026-12-21 13:00:00');
        $this->artisan('launches:send-emails');
        $this->artisan('launches:send-emails');
        Mail::assertSent(WeeklyNewsletter::class, 1);
        Mail::assertSent(WeeklyNewsletter::class, fn (WeeklyNewsletter $mail) => $mail->hasTo('fan@example.com')
            && $mail->issue['launches']->pluck('name')->all() === ['Popular', 'Middle', 'Quiet & Co']);

        $this->travelTo('2026-12-22 13:00:00');
        $this->artisan('launches:send-emails');
        Mail::assertSent(WeeklyNewsletter::class, 1);
    }

    public function test_quiet_weeks_and_the_off_switch_send_nothing(): void
    {
        Mail::fake();
        $this->travelTo('2026-12-21 13:00:00');

        config(['rankedlaunch.newsletter.enabled' => false]);
        $this->assertSame(0, app(Newsletter::class)->sendDue());

        config(['rankedlaunch.newsletter.enabled' => true]);
        Product::where('name', 'Middle')->delete();
        $this->assertSame(0, app(Newsletter::class)->sendDue());
        Mail::assertNothingSent();
    }

    public function test_a_mail_outage_is_retried_the_next_hour(): void
    {
        $this->travelTo('2026-12-21 13:00:00');
        $mailer = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Mail server down'));
        $this->assertSame(0, app(Newsletter::class)->sendDue());

        $this->assertNull(Subscriber::firstWhere('email', 'fan@example.com')->newsletter_sent_at);
        Mail::swap($mailer);
        Mail::fake();
        $this->assertSame(1, app(Newsletter::class)->sendDue());
    }

    public function test_the_email_reads_well_and_unsubscribes_in_one_click(): void
    {
        $subscriber = Subscriber::firstWhere('email', 'fan@example.com');
        $mail = new WeeklyNewsletter(app(Newsletter::class)->issue(today()), $subscriber->unsubscribeUrl());

        $mail->assertHasSubject('Popular, Middle and 1 more launch');
        $mail->assertSeeInHtml('9 upvotes')->assertDontSeeInHtml('0 upvotes')->assertSeeInText('Quiet & Co: Does things');
        $this->assertSame('List-Unsubscribe=One-Click', $mail->headers()->text['List-Unsubscribe-Post']);

        $this->post("/email/unsubscribe/newsletter/{$subscriber->id}")->assertForbidden(); // unsigned
        $this->assertNull($subscriber->fresh()->unsubscribed_at);
        $this->post($subscriber->unsubscribeUrl())->assertNoContent();
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
        $this->get($subscriber->unsubscribeUrl())->assertOk()->assertSee('Monday newsletter');
    }

    public function test_signing_up_only_subscribes_people_who_tick_the_box(): void
    {
        $data = ['name' => 'Ann', 'password' => 'secret-pass-1'];

        $this->post('/register', $data + ['email' => 'ann@example.com']);
        $this->post('/logout');
        $this->post('/register', $data + ['email' => 'Ben@example.com', 'newsletter' => '1']);

        $this->assertFalse(Subscriber::where('email', 'ann@example.com')->exists());
        $this->assertSame('signup', Subscriber::firstWhere('email', 'ben@example.com')?->source);
    }

    public function test_admin_can_preview_and_test_without_touching_subscribers(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin/subscribers')->assertOk()->assertSee('Next issue');
        $this->get('/admin/newsletter/preview')->assertOk()->assertSee('Popular');
        $this->post('/admin/newsletter/test')->assertRedirect();

        Mail::assertSent(WeeklyNewsletter::class, fn (WeeklyNewsletter $mail) => $mail->hasTo($admin->email));
        $this->assertNull(Subscriber::firstWhere('email', 'fan@example.com')->newsletter_sent_at);
    }
}
