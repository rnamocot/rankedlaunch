<?php

return [

    'name' => 'RankedLaunch',

    'tagline' => 'Launch your product. Climb the ranks.',

    // Shown on About, Terms, Privacy and Refunds. Fill these in before going live.
    'contact_email' => env('RL_CONTACT_EMAIL', 'hello@rankedlaunch.com'),
    'legal_name' => env('RL_LEGAL_NAME', 'RankedLaunch'),
    'legal_updated' => 'November 27, 2026',

    // Privacy-friendly analytics (optional). Plausible: set the domain. Umami: script URL + website ID.
    'analytics' => [
        'plausible_domain' => env('PLAUSIBLE_DOMAIN'),
        'umami_src' => env('UMAMI_SRC'),
        'umami_website_id' => env('UMAMI_WEBSITE_ID'),
    ],

    // Listings and launches. Every plan can list today or pick any future date.
    // When true, new listings wait for admin approval; when false they go live instantly.
    'review_listings' => (bool) env('RL_REVIEW_LISTINGS', true),
    // With review on: Free listings that pass every automatic check skip the queue (see ListingReviewer).
    'auto_approve' => (bool) env('RL_AUTO_APPROVE', true),
    'max_days_ahead' => 90,
    // Anonymous global chat ("Maker lounge") on public pages.
    'chat_enabled' => (bool) env('RL_CHAT_ENABLED', true),

    /*
     * Daily directory import from Hacker News "Show HN" (official public API).
     * Imported apps are listings: shown in Discover and categories, never ranked or awarded.
     */
    'show_hn_import' => [
        'enabled' => (bool) env('RL_SHOW_HN_IMPORT', true),
        'per_day' => (int) env('RL_SHOW_HN_PER_DAY', 10),
        'min_score' => (int) env('RL_SHOW_HN_MIN_SCORE', 20),
    ],
    'free_slots_per_day' => (int) env('RL_FREE_SLOTS_PER_DAY', 25),
    // Pro launches per day. Every Pro launch is featured, so this keeps the homepage rotation valuable.
    'paid_slots_per_day' => (int) env('RL_PAID_SLOTS_PER_DAY', 5),
    // How many Pro launches the homepage Featured row shows at once (rotates evenly).
    'featured_on_homepage' => 3,
    /*
     * "Go Pro" emails after a Free launch: one on each of these days after launch, then never again.
     * They stop when the maker upgrades or unsubscribes. per_run caps each hourly run so a backlog
     * goes out slowly; gap_days is the least time between two offers to the same maker (any app).
     */
    // One email to people who opened checkout and left, a few hours later.
    'checkout_reminders' => true,

    /*
     * The Monday newsletter: sent from this hour (UTC), a batch per hourly run so the mail host
     * never throttles us, and skipped when last week had fewer than min_launches.
     */
    'newsletter' => [
        'enabled' => true,
        'hour' => 13,
        'per_run' => (int) env('RL_NEWSLETTER_PER_RUN', 50),
        'min_launches' => 3,
    ],

    'pro_offers' => [
        'enabled' => (bool) env('RL_PRO_OFFERS', true),
        'days' => [3, 10, 24],
        'gap_days' => 3,
        'per_run' => (int) env('RL_PRO_OFFERS_PER_RUN', 5),
    ],

    // Plans (prices in USD cents). variant_id = LemonSqueezy variant for that plan.
    'plans' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'features' => [
                'List today or pick any launch day',
                'Ranked on the daily board',
                'Launch hub: stats, share kit and badges',
                'Website audit: score and top 3 fixes',
                'Nofollow link',
            ],
        ],
        'pro' => [
            'name' => 'Pro',
            'price' => 3900,
            'variant_id' => env('LEMONSQUEEZY_VARIANT_PRO'),
            'featured_days' => 7,
            // :days is replaced with featured_days (see Pricing::features).
            'features' => [
                'Everything in Free',
                'Dofollow backlink that stays (SEO value)',
                'Featured on the homepage for :days days, first on launch day',
                'Pinned at the top of your category for :days days',
                'Shown first in Discover for :days days',
                '“Featured” label next to your launch',
                'Pro badge on your launch and maker profile, for good',
                'Blue verified seal next to your name',
                'Analytics: traffic sources, devices, countries and daily trends',
                'Sell your app: show a price and hear from buyers, no commission',
                'Full website audit: every fix, check again any time',
                'Featured in “Pro picks” on blog posts',
                'No review wait: live as soon as you pay',
            ],
        ],
    ],

    // Limited launch offer: the first `limit` purchases of `plan` cost `price`,
    // then it switches back to the plan's normal price automatically.
    'promo' => [
        'enabled' => (bool) env('RL_PROMO_ENABLED', true),
        'plan' => 'pro',
        'price' => (int) env('RL_PROMO_PRICE', 2000),
        'limit' => (int) env('RL_PROMO_LIMIT', 50),
        'label' => 'Launch offer',
    ],

    // Tell Bing and other IndexNow search engines about new app pages (live site only).
    'indexnow' => (bool) env('RL_INDEXNOW', env('APP_ENV') === 'production'),

    // paypal, polar or lemonsqueezy
    'payment_provider' => env('PAYMENT_PROVIDER', 'paypal'),
    // Master switch for selling Pro. Off = the site presents as free (early access),
    // even if provider keys are set. Flip in Admin → Settings once the provider approves you.
    'payments_enabled' => (bool) env('RL_PAYMENTS_ENABLED', false),

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        // Webhook ID from the PayPal developer dashboard (used to verify deliveries).
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'sandbox' => (bool) env('PAYPAL_SANDBOX', false),
    ],

    'polar' => [
        'access_token' => env('POLAR_ACCESS_TOKEN'),
        'webhook_secret' => env('POLAR_WEBHOOK_SECRET'),
        'sandbox' => (bool) env('POLAR_SANDBOX', false),
        // Polar product IDs. pro_promo is the discounted launch-offer product.
        'products' => [
            'pro' => env('POLAR_PRODUCT_PRO'),
            'pro_promo' => env('POLAR_PRODUCT_PRO_PROMO'),
        ],
    ],

    'lemonsqueezy' => [
        'api_key' => env('LEMONSQUEEZY_API_KEY'),
        'store_id' => env('LEMONSQUEEZY_STORE_ID'),
        'webhook_secret' => env('LEMONSQUEEZY_WEBHOOK_SECRET'),
    ],

];
