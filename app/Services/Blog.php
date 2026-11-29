<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * File-based blog. Post metadata lives here; each post body is a Blade view
 * at resources/views/blog/posts/{slug}.blade.php. Images are self-hosted
 * Unsplash photos in public/images/blog/{slug}.webp.
 */
class Blog
{
    /**
     * @var array<int, array{slug: string, title: string, seo_title: string, description: string, excerpt: string, published: string, updated?: string, image_alt: string, faq: array<int, array{0: string, 1: string}>}>
     */
    private const POSTS = [
        [
            'slug' => 'product-hunt-alternatives',
            'title' => 'Product Hunt Alternatives: 15 Places to Launch Your Startup in 2026',
            'seo_title' => '15 Product Hunt Alternatives to Launch Your Startup (2026)',
            'description' => 'The best Product Hunt alternatives for indie makers in 2026: launch boards, startup directories and communities that send real users and backlinks.',
            'excerpt' => 'Product Hunt is one launch, on one day. Here are 15 other launch platforms, directories and communities where indie makers find early users, and how to use each one.',
            'published' => '2026-11-29',
            'image_alt' => 'Overhead view of a team working on several laptops around a shared table',
            'faq' => [
                ['What is the best alternative to Product Hunt?', 'There is no single best one. For developer tools, Show HN and DevHunt work well. For SaaS and AI tools, daily ranked launch boards like RankedLaunch, plus directories like BetaList and SaaSHub, give you both visitors and lasting backlinks. Most makers get the best results by launching on several platforms over two or three weeks.'],
                ['Is it worth launching on Product Hunt in 2026?', 'It can be, if you already have an audience to bring on launch day. Without one, smaller launch boards are often a better first step, because your product competes with fewer launches and stays visible longer.'],
                ['Are startup directories free?', 'Most have a free listing. Many also sell paid options such as skipping a review queue or a featured placement. Start with the free tiers and only pay where the traffic is proven.'],
                ['Should I launch on several platforms on the same day?', 'Usually not. Spread your launches over a few weeks so you can reply to every comment, fix issues people report, and reuse what you learned on the next launch.'],
            ],
        ],
        [
            'slug' => 'product-launch-checklist',
            'title' => 'The Product Launch Checklist: What to Do Before, During and After Launch Day',
            'seo_title' => 'Product Launch Checklist: Before, During & After Launch Day',
            'description' => 'A step-by-step product launch checklist for indie makers and startups: what to prepare 2 weeks before, what to do on launch day, and how to keep momentum after.',
            'excerpt' => 'Most launches fail in the two weeks before launch day, not on it. This checklist walks through everything to prepare, the launch day schedule, and the follow-up that turns a spike into steady growth.',
            'published' => '2026-11-29',
            'image_alt' => 'A person sketching app screens and notes on paper next to a phone on a wooden desk',
            'faq' => [
                ['How far in advance should I plan a product launch?', 'Two to four weeks is enough for most indie products. That gives you time to fix onboarding, prepare your listing assets, and tell the people who already follow your work.'],
                ['What time should I launch my product?', 'Launch when the platform day starts. On RankedLaunch, launches go live at 00:00 UTC and voting runs for 24 hours, so an early start gives you the full day to collect votes and feedback.'],
                ['What should a launch post include?', 'A clear one-line tagline, three to five screenshots or a short demo video, who the product is for, what problem it solves, pricing, and a short personal note from the maker.'],
                ['What do I do after launch day?', 'Reply to every comment, email everyone who signed up, add your launch badge to your website, write a short recap of the numbers, and plan your next launch on a different platform.'],
            ],
        ],
        [
            'slug' => 'how-to-get-first-100-users',
            'title' => 'How to Get Your First 100 Users (Without a Marketing Budget)',
            'seo_title' => 'How to Get Your First 100 Users for Your SaaS or App',
            'description' => 'Budget-free ways to get your first 100 users for a SaaS, app or side project: direct outreach, communities, launch platforms and content that compounds.',
            'excerpt' => 'Your first 100 users will not come from ads or SEO. They come from doing things that do not scale. Here is a practical playbook, with the order to do things in.',
            'published' => '2026-11-29',
            'image_alt' => 'A small group of people working on laptops together around a wooden table',
            'faq' => [
                ['How long does it take to get the first 100 users?', 'For most indie products it takes between a few weeks and a few months. Makers who do direct outreach every day and launch on several platforms usually get there fastest.'],
                ['Where do the first users of a startup come from?', 'Usually from the founder’s own network, online communities where the target users already spend time, launch platforms and startup directories, and direct one-to-one outreach.'],
                ['Should I offer my product for free to get users?', 'A free plan or a free trial lowers the barrier, but get at least a few people to pay early. Paying users give the most honest feedback about whether the product solves a real problem.'],
                ['Do I need a large social media following?', 'No. A following helps, but direct outreach, communities and launch platforms work without one. Many makers build their following during the first 100 users, not before.'],
            ],
        ],
        [
            'slug' => 'backlinks-for-new-websites',
            'title' => 'How to Get Backlinks for a New Website: A Practical Guide for Startups',
            'seo_title' => 'How to Get Backlinks for a New Website (Startup Guide)',
            'description' => 'How new websites and startups earn their first quality backlinks: launch platforms, directories, free tools, guest content and digital PR. No spam, no paid links.',
            'excerpt' => 'A brand new domain has no authority, so even great pages struggle to rank. These are the honest ways to earn your first backlinks, starting with the ones that take an afternoon.',
            'published' => '2026-11-29',
            'image_alt' => 'A laptop on a desk showing a website analytics dashboard with traffic charts',
            'faq' => [
                ['How many backlinks does a new website need?', 'There is no fixed number. A handful of relevant, trusted links usually does more for a new site than hundreds of low-quality ones. Focus on links from sites your customers actually read.'],
                ['Do startup directory backlinks help SEO?', 'Links from well-maintained, moderated directories and launch boards help a new site get discovered and indexed, and they send real referral traffic. Avoid directories that accept everything and exist only to sell links.'],
                ['Are nofollow links useless?', 'No. Nofollow links still send visitors, help search engines discover your pages, and make your link profile look natural. Many of your best early customers may arrive through them.'],
                ['Should I buy backlinks?', 'No. Buying links that pass ranking signals breaks Google’s spam policies and can get your site demoted. Spend that money on making something worth linking to instead.'],
            ],
        ],
        [
            'slug' => 'market-saas-with-no-budget',
            'title' => 'How to Market Your SaaS With No Budget: 12 Tactics That Actually Work',
            'seo_title' => 'How to Market a SaaS With No Budget: 12 Tactics',
            'description' => '12 zero-budget SaaS marketing tactics for indie makers and bootstrapped founders: launches, building in public, SEO content, free tools, communities and more.',
            'excerpt' => 'Bootstrapped founders have more time than money. These 12 marketing tactics cost nothing but effort, and most of them keep paying off long after you do the work.',
            'published' => '2026-11-29',
            'image_alt' => 'Letter tiles spelling digital marketing on a wooden table',
            'faq' => [
                ['What is the cheapest way to market a SaaS?', 'Launching on product launch platforms, writing helpful content around the problems your product solves, and taking part in communities where your users already are. All three cost time instead of money.'],
                ['How long does free SaaS marketing take to work?', 'Launches and community posts can bring users within days. SEO content usually takes three to six months to rank, but it keeps sending traffic for years.'],
                ['Is building in public worth it?', 'For most indie makers, yes. Sharing progress, numbers and lessons builds trust and an audience that shows up on your launch days. Share what is useful to others, not only wins.'],
                ['Which marketing channel should I start with?', 'Start where your users already gather. For developers that might be Hacker News and GitHub; for marketers it might be LinkedIn; for consumers it might be Reddit or TikTok. Pick one or two and do them well.'],
            ],
        ],
    ];

    /**
     * All posts, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        return collect(self::POSTS)
            ->map(fn (array $post): array => $this->hydrate($post))
            ->sortByDesc(fn (array $post) => $post['published']->timestamp)
            ->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        return $this->all()->firstWhere('slug', $slug);
    }

    /**
     * Other posts to read next, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function related(string $slug, int $limit = 3): Collection
    {
        return $this->all()->reject(fn (array $post) => $post['slug'] === $slug)->take($limit)->values();
    }

    /**
     * @param  array<string, mixed>  $post
     * @return array<string, mixed>
     */
    private function hydrate(array $post): array
    {
        return [
            ...$post,
            'published' => Carbon::parse($post['published']),
            'updated' => Carbon::parse($post['updated'] ?? $post['published']),
            'image' => asset('images/blog/'.$post['slug'].'.webp'),
            'url' => route('blog.show', $post['slug']),
            'view' => 'blog.posts.'.$post['slug'],
        ];
    }
}
