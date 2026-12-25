<?php

namespace App\Mail;

use App\Models\Product;
use App\Models\User;
use App\Services\Payments;
use App\Services\Pricing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Every email a maker gets about one launch.
 * Types: booked, approved, rejected, tomorrow, live, results, the promotional pro_offer sequence and checkout_reminder.
 */
class LaunchEmail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPES = ['booked', 'approved', 'rejected', 'tomorrow', 'live', 'results', ...self::OPTIONAL];

    /** Set by forRecipient() for admin previews and test sends. */
    public ?User $recipient = null;

    public function __construct(public Product $product, public string $type) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->copy()['subject']);
    }

    /** Promotional emails people can opt out of, in the order they are sent. Launch-lifecycle emails are transactional. */
    public const PROMOTIONAL = ['pro_offer', 'pro_offer_2', 'pro_offer_3'];

    /** Everything with an unsubscribe link. */
    public const OPTIONAL = [...self::PROMOTIONAL, 'checkout_reminder'];

    /**
     * One-click unsubscribe headers (RFC 8058) on promotional emails, which Gmail and Yahoo
     * expect from senders; without them offers are far more likely to land in spam.
     */
    public function headers(): Headers
    {
        $url = $this->unsubscribeUrl();

        return new Headers(text: $url ? [
            'List-Unsubscribe' => '<'.$url.'>, <mailto:'.config('rankedlaunch.contact_email').'?subject=unsubscribe>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.launch',
            text: 'emails.launch-text',
            with: $this->copy() + ['product' => $this->product, 'unsubscribeUrl' => $this->unsubscribeUrl()],
        );
    }

    /**
     * Admin previews and test sends: unsubscribe links point at this user instead of the
     * app's maker, so testing can never opt a real maker out.
     */
    public function forRecipient(User $recipient): static
    {
        $this->recipient = $recipient;

        return $this;
    }

    private function unsubscribeUrl(): ?string
    {
        $user = $this->recipient ?? $this->product->user;

        if (! in_array($this->type, self::OPTIONAL) || ! $user) {
            return null;
        }

        return URL::signedRoute('email.unsubscribe', ['user' => $user->id]);
    }

    /** Subject and body copy for this email type. */
    private function copy(): array
    {
        $p = $this->product;
        $name = $p->name;
        $date = $p->launch_date?->format('l, M j');
        // When the launch goes live / voting closes, in the maker's own time zone if we know it.
        $liveAt = $p->launch_date ? $p->user->localTime(Carbon::parse($p->launch_date->toDateString(), 'UTC')) : null;
        $closesAt = $p->launch_date ? $p->user->localTime(Carbon::parse($p->launch_date->toDateString(), 'UTC')->addDay()) : null;
        $hub = route('launch.hub', $p);
        $public = route('product', $p);

        return match ($this->type) {
            'booked' => [
                'subject' => "You're booked: {$name} launches {$date}",
                'preheader' => 'Here’s what happens between now and launch day.',
                'heading' => "{$name} is booked for {$date}",
                'lines' => array_filter([
                    'Thanks for launching on RankedLaunch. A real person will review your listing, usually within 24 hours. We’ll email you when it’s approved.',
                    'In the meantime, your launch hub has a share kit, a launch-day checklist and a countdown.',
                    $this->upsellLine(),
                ]),
                'cta' => ['Open your launch hub', $hub],
            ],
            'approved' => [
                'subject' => "{$name} is approved",
                'preheader' => "You go live on {$date} at {$liveAt}.",
                'heading' => "{$name} is approved",
                'lines' => [
                    "You’re on the board. {$name} goes live on {$date} at {$liveAt}.",
                    'Now is a good time to write your launch posts and tell your users the date. Your share kit has ready-to-post text for X and LinkedIn.',
                ],
                'cta' => ['Get your share kit', $hub],
            ],
            'rejected' => [
                'subject' => "About your {$name} submission",
                'preheader' => 'We couldn’t approve this one.',
                'heading' => "We couldn’t approve {$name}",
                'lines' => array_filter([
                    'Reason: '.($p->rejection_reason ?: 'It doesn’t meet our listing guidelines.'),
                    $p->plan !== 'free' ? 'Since you paid for this launch, we’ll refund you in full.' : null,
                    'If you think we got it wrong, just reply to this email.',
                ]),
                'cta' => ['Go to your dashboard', route('dashboard')],
            ],
            'tomorrow' => [
                'subject' => "{$name} launches tomorrow",
                'preheader' => 'A quick checklist for launch day.',
                'heading' => 'Tomorrow’s the day',
                'lines' => [
                    "{$name} goes live at {$liveAt}. The first few hours decide most of the ranking, so have these ready before then:",
                ],
                'list' => [
                    'Your launch post for X and LinkedIn (in your share kit)',
                    'A short message for your users, waitlist or newsletter',
                    'Where you’ll share it: Show HN, r/SideProject, Indie Hackers',
                ],
                'cta' => ['Open your launch hub', $hub],
            ],
            'live' => [
                'subject' => "{$name} is live: here’s your launch post",
                'preheader' => "Ready to share. Voting is open until {$closesAt}.",
                'heading' => "{$name} is live",
                'lines' => [
                    "Voting is open until {$closesAt}. The people most likely to upvote are the ones who already know your app, so tell them first. Here’s a post you can use as it is or change:",
                ],
                'post' => $p->launchPost(),
                'postLinks' => [
                    'Post on X' => 'https://x.com/intent/post?text='.rawurlencode($p->launchPost()),
                    'Share on LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($public),
                ],
                'outro' => 'Two more quick ones: send the link directly to a few of your users, and reply to every comment on your page.',
                'cta' => ['See your launch', $public],
                'secondary' => ['Share kit and live stats', $hub],
            ],
            'results' => $this->resultsContent($hub),
            'pro_offer' => $this->proOfferContent($hub),
            'pro_offer_2' => $this->proAnalyticsContent($hub),
            'pro_offer_3' => $this->proLastCallContent($hub),
            'checkout_reminder' => $this->checkoutReminderContent($hub),
        };
    }

    private function resultsContent(string $hub): array
    {
        $p = $this->product;
        $rank = $p->dailyRank();
        $won = $rank && $rank <= Product::AWARD_TOP && $p->votes_count > 0;

        return [
            'subject' => $won ? "{$p->name} finished #{$rank} Product of the Day" : "Your launch results for {$p->name}",
            'preheader' => number_format($p->votes_count).' upvotes, '.number_format($p->clicks_count).' visits to your site.',
            'heading' => $won ? "#{$rank} Product of the Day" : 'Your launch results',
            'lines' => array_filter([
                $won
                    ? "Congratulations. {$p->name} finished #{$rank} yesterday. Your badge now shows it. Add it to your site and share the news."
                    : "Here’s how {$p->name} did yesterday. Your page and stats stay up, and keep counting.",
                $p->is_dofollow ? null : 'Want a dofollow backlink from your page? You can upgrade any time.',
            ]),
            'stats' => [
                'Rank' => $rank ? '#'.$rank : '—',
                'Upvotes' => number_format($p->votes_count),
                'Page views' => number_format($p->views_count),
                'Site visits' => number_format($p->clicks_count),
            ],
            'cta' => [$won ? 'Get your winner badge' : 'See full results', $hub],
        ];
    }

    /** One-time follow-up a few days after a Free launch: their numbers, then what Pro adds. */
    private function proOfferContent(string $hub): array
    {
        $p = $this->product;
        $days = config('rankedlaunch.plans.pro.featured_days', 7);
        $offer = $this->offerLine();

        return [
            'subject' => "Give {$p->name} a second launch week",
            'preheader' => "Pro puts {$p->name} on the homepage for {$days} days and adds a dofollow backlink.",
            'heading' => "Keep {$p->name} in front of people",
            'lines' => [
                "{$p->name} has been live for a few days. Most launches get their traffic in the first 48 hours, then go quiet. Pro gives yours a second wave:",
            ],
            'benefits' => true,
            'list' => [
                "{$days} days on the homepage banner, first in your category and in Discover",
                'A dofollow backlink from your page that stays for good (real SEO value)',
                'Analytics: where your visitors come from, devices, countries and daily trends',
                'The blue Pro badge on your launch and a verified seal next to your name',
                'A spot in the Pro verified shelf and in “Pro picks” on our blog',
            ],
            'stats' => [
                'Upvotes' => number_format($p->votes_count),
                'Page views' => number_format($p->views_count),
                'Site visits' => number_format($p->clicks_count),
            ],
            'outro' => $offer.' Pro never changes your rank: rankings stay by votes only.',
            'cta' => ["Upgrade {$p->name} to Pro", $hub.'#upgrade'],
            'secondary' => ['Compare Free and Pro', route('pricing')],
        ];
    }

    /** Second offer: leads with analytics rather than repeating the first. */
    private function proAnalyticsContent(string $hub): array
    {
        $p = $this->product;
        $views = number_format($p->views_count).' '.Str::plural('view', $p->views_count);

        return [
            'subject' => "Where do {$p->name}’s visitors come from?",
            'preheader' => 'See the sites, devices and days behind your numbers.',
            'heading' => 'Know what’s sending you visitors',
            'lines' => [
                ($p->views_count ? "{$p->name} has had {$views} on RankedLaunch so far. " : '').'Pro shows you where your visitors come from, so you know which channel is worth your next post:',
            ],
            'benefits' => true,
            'list' => [
                'Traffic sources by name: Google, X, Reddit, Hacker News and other sites',
                'Your own channels, using ?ref= links you can put anywhere',
                'Page views and site visits for every day, with week-on-week change',
                config('rankedlaunch.plans.pro.featured_days', 7).' days featured on the homepage, your category and Discover',
            ],
            'outro' => $this->offerLine().' Pro never changes your rank: rankings stay by votes only.',
            'cta' => ['See what Pro adds', $hub.'#upgrade'],
            'secondary' => ['Compare Free and Pro', route('pricing')],
        ];
    }

    /** Third and last offer: short, and says it is the last. */
    private function proLastCallContent(string $hub): array
    {
        $p = $this->product;
        $days = config('rankedlaunch.plans.pro.featured_days', 7);

        return [
            'subject' => "One last note about {$p->name}",
            'preheader' => 'This is the last email about upgrading this launch.',
            'heading' => "Bring {$p->name} back to the homepage",
            'lines' => [
                "Upgrading puts {$p->name} back on the homepage for {$days} days, starting the day you upgrade, and turns on full analytics.",
                $this->offerLine(),
                "This is the last email we’ll send about upgrading {$p->name}. Your page, votes and badge stay up either way.",
            ],
            'cta' => ["Upgrade {$p->name} to Pro", $hub.'#upgrade'],
            'secondary' => ['Compare Free and Pro', route('pricing')],
        ];
    }

    /** They opened checkout and left. Helpful first: what happened, how to finish, and the free way out. */
    private function checkoutReminderContent(string $hub): array
    {
        $p = $this->product;
        $waiting = $p->status === 'awaiting_payment';

        return [
            'subject' => "Your Pro upgrade for {$p->name} isn’t finished",
            'preheader' => 'You haven’t been charged. You can pick up where you left off.',
            'heading' => 'Pick up where you left off',
            'lines' => array_filter([
                "You started upgrading {$p->name} to Pro, but the payment didn’t go through. You haven’t been charged.",
                $waiting ? "{$p->name} won’t launch until you pay or switch it to Free, so it’s worth a minute now." : null,
            ]),
            'benefits' => true,
            'list' => [
                config('rankedlaunch.plans.pro.featured_days', 7).' days featured on the homepage, your category and Discover',
                'Analytics that show where your visitors come from',
                'A Pro badge on your launch and profile, and a dofollow link',
            ],
            'outro' => $this->offerLine().' If we don’t approve your app, you get a full refund. Did something go wrong at checkout? Reply and tell us.',
            'cta' => ['Finish payment', $hub.'#finish-payment'],
            'secondary' => $waiting ? ['Launch free instead', route('submit.plan', $p)] : ['Compare Free and Pro', route('pricing')],
        ];
    }

    private function offerLine(): string
    {
        $pricing = app(Pricing::class);
        $price = Pricing::dollars($pricing->priceFor('pro'));

        return $pricing->isPromoPlan('pro')
            ? "Launch offer: {$price} instead of ".Pricing::dollars($pricing->regularPrice('pro')).", {$pricing->promoRemaining()} ".Str::plural('spot', $pricing->promoRemaining()).' left. One-time, no subscription.'
            : "{$price}, one-time. No subscription.";
    }

    private function upsellLine(): ?string
    {
        if ($this->product->plan !== 'free' || ! app(Payments::class)->available()) {
            return null;
        }

        $pricing = app(Pricing::class);
        $price = Pricing::dollars($pricing->priceFor('pro'));
        $offer = $pricing->isPromoPlan('pro') ? " (launch offer, {$pricing->promoRemaining()} ".Str::plural('spot', $pricing->promoRemaining()).' left)' : '';

        return 'Want your launch to help your SEO too? A '.config('rankedlaunch.plans.pro.name')." adds a dofollow backlink from your page, for {$price}{$offer}, one-time.";
    }
}
