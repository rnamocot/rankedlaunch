<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * File-based blog. Post metadata lives here; each post body is a Blade view
 * at resources/views/blog/posts/{slug}.blade.php. Images are self-hosted
 * Unsplash photos in public/images/blog/{slug}.webp.
 */
class Blog
{
    /** @var array<string, int>|null "slug:mtime" => minutes, loaded from cache once per request */
    private ?array $readingMinutes = null;

    /** Topic of each post, for the blog index filter. Posts not listed fall under "Guides". */
    public const TOPICS = [
        'product-hunt-alternatives' => 'Launch',
        'product-launch-checklist' => 'Launch',
        'how-to-write-a-tagline' => 'Launch',
        'how-to-launch-on-show-hn' => 'Launch',
        'where-to-submit-your-ai-tool' => 'Marketing',
        'get-your-app-mentioned-by-chatgpt' => 'Marketing',
        'how-to-sell-a-side-project' => 'Growth',
        'how-to-get-first-100-users' => 'Growth',
        'build-in-public-guide' => 'Growth',
        'how-to-find-beta-testers' => 'Growth',
        'backlinks-for-new-websites' => 'Marketing',
        'market-saas-with-no-budget' => 'Marketing',
        'quiz-funnel-lead-generation' => 'Marketing',
        'how-to-validate-a-startup-idea' => 'Product',
        'saas-pricing-strategy' => 'Product',
        'listen-to-philippine-radio-online' => 'Tools & apps',
        'rice-store-management-app' => 'Tools & apps',
        'pickleball-club-management-software' => 'Tools & apps',
        'sari-sari-store-inventory-app' => 'Tools & apps',
        'offline-pos-for-sari-sari-store' => 'Tools & apps',
        'crm-for-freelancers' => 'Tools & apps',
        'free-online-tools-for-developers' => 'Tools & apps',
        'how-to-do-the-ai-zombie-trend' => 'Tools & apps',
    ];

    /**
     * @var array<int, array{slug: string, title: string, seo_title: string, description: string, excerpt: string, published: string, updated?: string, image_alt: string, illustration?: bool, faq: array<int, array{0: string, 1: string}>}>
     */
    private const POSTS = [
        [
            'slug' => 'how-to-launch-on-show-hn',
            'title' => 'How to Launch on Show HN (Without Getting It Wrong)',
            'seo_title' => 'How to Launch on Show HN: Title, Rules and First Comment',
            'description' => 'How to launch on Show HN: what the rules allow, how to write the title and first comment, why you should never ask for upvotes, and what to do after you post.',
            'excerpt' => 'Show HN puts your product in front of people who will really try it. Here is what the rules allow, how to write the title and first comment, and how to handle the day.',
            'published' => '2026-12-28',
            'image_alt' => 'Illustration of a ranked list with the top row highlighted in orange',
            'illustration' => true,
            'faq' => [
                ['What is Show HN?', 'Show HN is a section of Hacker News for things you have made that other people can try, such as apps, tools, games and hardware. You post by submitting a story whose title starts with “Show HN”.'],
                ['Can I ask friends to upvote my Show HN?', 'No. The Show HN guidelines ask you not to have friends upvote or comment. Share your product with them on another day or through another channel instead.'],
                ['Do I need to remove the sign-up from my app?', 'It is not strictly required, but the guidelines ask you to make trying it easy, ideally without sign-ups or emails. A demo with sample data is a good middle way.'],
                ['Can I post the same product again?', 'Small updates usually are not enough for a new Show HN. A major overhaul is probably fine.'],
            ],
        ],
        [
            'slug' => 'where-to-submit-your-ai-tool',
            'title' => 'Where to Submit Your AI Tool (and Which Directories to Skip)',
            'seo_title' => 'Where to Submit Your AI Tool: Directories Worth Your Time',
            'description' => 'Where to submit your AI tool: launch boards, AI directories and communities, how to spot dead directories, when paying makes sense, and a two-week plan.',
            'excerpt' => 'There are hundreds of AI directories and many are not worth your time. Here is how to pick the few that are, write one good listing, and track what each one sends you.',
            'published' => '2027-01-04',
            'image_alt' => 'Illustration of a grid of app tiles with one highlighted in orange',
            'illustration' => true,
            'faq' => [
                ['Where can I submit my AI tool for free?', 'Launch boards such as RankedLaunch have a free plan, and several AI and software directories accept free submissions. Check each site’s own submit page, because the free options change.'],
                ['How many AI directories should I submit to?', 'Around five that are active and show up in search is a good start. Track the results for a month before you add more.'],
                ['Are paid AI directory listings worth it?', 'Sometimes. Try the free options first, then pay for one at a time with a tracking link, and compare what it sent you with what a customer is worth.'],
                ['Do AI directory links help my SEO?', 'A listing on a relevant site with real readers can help people and search engines find you. Buying links only to improve rankings goes against Google’s spam policies.'],
            ],
        ],
        [
            'slug' => 'get-your-app-mentioned-by-chatgpt',
            'title' => 'How to Get Your App Mentioned by ChatGPT and Other AI Assistants',
            'seo_title' => 'How to Get Your App Mentioned by ChatGPT',
            'description' => 'How to get your app mentioned by ChatGPT, Claude and Perplexity: allow the right crawlers, describe your app clearly, earn mentions and test your results.',
            'excerpt' => 'More people now ask an AI assistant which app to use. You cannot buy a mention, but you can make your app easy to find, read and describe correctly.',
            'published' => '2027-01-11',
            'image_alt' => 'Illustration of a chat window with one line of the answer highlighted in orange',
            'illustration' => true,
            'faq' => [
                ['Can I pay to be recommended by ChatGPT?', 'Nobody can sell you a guaranteed mention in an AI assistant’s answer. You can make your pages easy to find and read, and get described on sites that assistants already use as sources.'],
                ['Which crawler should I allow for ChatGPT search?', 'OAI-SearchBot. OpenAI uses it for ChatGPT’s search features and says sites that opt out will not be shown in its search answers. GPTBot is a separate crawler used for training.'],
                ['Do I need an llms.txt file?', 'It is optional. It is a simple text summary of your site for AI tools, but there is no guarantee that any assistant reads it. Clear pages matter more.'],
                ['How long does it take to show up?', 'It varies. Pages found through live search can appear soon after they are indexed, while a model’s built-in knowledge only changes when a new version is trained.'],
            ],
        ],
        [
            'slug' => 'how-to-sell-a-side-project',
            'title' => 'How to Sell a Side Project or Small App',
            'seo_title' => 'How to Sell a Side Project or Small App',
            'description' => 'How to sell a side project or small app: what to prepare, how to set a price, where to find buyers, how to avoid scams, and a safe handover checklist.',
            'excerpt' => 'A working app saves its next owner months, so yours may be worth more than you think. Here is how to prepare it, price it, find a buyer and hand it over safely.',
            'published' => '2027-01-18',
            'image_alt' => 'Illustration of an app tile with an orange price tag',
            'illustration' => true,
            'faq' => [
                ['Can I sell an app that makes no money?', 'Yes. Buyers sometimes want the code, the domain or the users. Say clearly that it has no revenue and price it on what it would cost to rebuild.'],
                ['How much is my side project worth?', 'There is no fixed formula. For a profitable app, start from yearly profit and compare it with recent sales of similar apps. Growth raises the price, and heavy manual work lowers it.'],
                ['Where can I sell a small app?', 'Start with your own users and companies with similar customers. Marketplaces include Acquire.com, Flippa, Microns and SideProjectors, and makers with a Pro app can list it for sale on RankedLaunch.'],
                ['How do I get paid safely?', 'Use an escrow service that holds the money until the handover is done. Choose it yourself and type the address in by hand, because fake escrow links are a common scam.'],
            ],
        ],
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
        [
            'slug' => 'how-to-validate-a-startup-idea',
            'title' => 'How to Validate a Startup Idea Before You Build It',
            'seo_title' => 'How to Validate a Startup Idea Before You Build It',
            'description' => 'A step-by-step guide to validating a startup or SaaS idea: problem interviews, landing page tests, pre-sales and the signals that mean you should build.',
            'excerpt' => 'Most products fail because nobody needed them, not because the code was bad. Here is how to test an idea in days, with conversations and small experiments, before you spend months building.',
            'published' => '2026-11-29',
            'image_alt' => 'People talking around a table with laptops during a discussion',
            'faq' => [
                ['How long does it take to validate a startup idea?', 'You can get strong early signals in one to three weeks: a dozen problem interviews, a landing page test and a few attempts to pre-sell. Validation never fully ends, but that is enough to decide whether to build.'],
                ['What is the best way to validate an idea?', 'Talk to people who have the problem and ask about their past behavior, not their opinions. Then ask for a real commitment: an email, a call, a deposit or a pre-order. Commitments are much stronger evidence than compliments.'],
                ['Is a waitlist enough to validate an idea?', 'A waitlist is a weak signal on its own, because signing up costs nothing. It becomes useful when you follow up with the people on it and some of them agree to pay or to spend real time testing.'],
                ['Should I build an MVP to validate my idea?', 'Only after cheaper tests. Interviews, a landing page and a manual or no-code version of the service often answer the key questions faster than an MVP. Build when you know the problem is real and people want your solution.'],
            ],
        ],
        [
            'slug' => 'saas-pricing-strategy',
            'title' => 'SaaS Pricing Strategy for Indie Makers: How to Price Your Product',
            'seo_title' => 'SaaS Pricing Strategy: How to Price Your Product',
            'description' => 'How to price a SaaS or app as an indie maker: value-based pricing, choosing a pricing model, free plans vs. trials, tiers, and when to raise prices.',
            'excerpt' => 'Most indie makers charge too little. This guide explains how to set a price based on value, pick a pricing model, design your tiers and test your way to a price that grows the business.',
            'published' => '2026-11-29',
            'image_alt' => 'Two people reviewing numbers on paper next to laptops on a desk',
            'faq' => [
                ['How much should I charge for my SaaS?', 'Start from the value the product creates for the customer, not from your costs. A common rule of thumb is to capture around a tenth of the value you deliver. Then test: if nobody ever pushes back on price, it is probably too low.'],
                ['Should my SaaS have a free plan?', 'A free plan works when the product spreads by being used and free users cost very little to serve. If your product needs setup or support, a free trial or a money-back guarantee usually converts better.'],
                ['How many pricing tiers should I have?', 'Two or three tiers are enough for most indie products. Each tier should match a clear type of customer, and the difference between tiers should be easy to understand.'],
                ['When should I raise my prices?', 'When most people buy without hesitation, when you have added a lot of value since launch, or when customers say the product is cheap. Keep existing customers on their old price for a while to reward early support.'],
            ],
        ],
        [
            'slug' => 'how-to-write-a-tagline',
            'title' => 'How to Write a Product Tagline That Makes People Click',
            'seo_title' => 'How to Write a Product Tagline (With Examples)',
            'description' => 'How to write a product tagline and one-line description that people understand instantly, with formulas, before-and-after examples and common mistakes to avoid.',
            'excerpt' => 'On a launch board, your tagline gets about two seconds. Here is how to write one that says what your product does, who it is for and why it matters, with formulas and real before-and-after examples.',
            'published' => '2026-11-29',
            'image_alt' => 'Two people pointing at a laptop screen while reviewing a design',
            'faq' => [
                ['How long should a product tagline be?', 'Aim for under 60 characters, or about 6 to 10 words. That fits on launch boards, in search results and in social previews without being cut off.'],
                ['What is the difference between a slogan and a tagline?', 'A slogan is a memorable brand line, often for a campaign. A product tagline for a launch is more practical: it explains what the product does and for whom, so a stranger understands it instantly.'],
                ['Should my tagline include keywords?', 'Yes, if it still reads naturally. Including the words people search for, like “invoice app” or “AI meeting notes”, helps your product page rank and makes the tagline clearer.'],
                ['How do I test a tagline?', 'Show it to someone who does not know your product and ask them to explain what it does. Compare click rates on launch boards or ads, and try different versions on your landing page.'],
            ],
        ],
        [
            'slug' => 'build-in-public-guide',
            'title' => 'Build in Public: A Practical Guide for Indie Makers',
            'seo_title' => 'Build in Public: A Practical Guide for Indie Makers',
            'description' => 'What building in public means, why it works for indie makers, what to share and what not to, post ideas, and how to turn followers into users.',
            'excerpt' => 'Building in public turns the work you already do into marketing. Here is what to share, where to share it, a list of post ideas, and how to avoid the common traps.',
            'published' => '2026-11-29',
            'image_alt' => 'A laptop showing code on a bright desk next to a plant and a coffee cup',
            'faq' => [
                ['What does building in public mean?', 'It means sharing the process of building your product openly: progress, decisions, numbers, mistakes and lessons. People follow along, give feedback and often become your first users.'],
                ['Where should I build in public?', 'Where your audience already is. X and LinkedIn are common, Indie Hackers suits founders, and a newsletter or blog gives you a channel you own. Pick one main platform and post consistently.'],
                ['Is it risky to share revenue and ideas publicly?', 'Ideas are rarely copied, and execution is what matters. Share what you are comfortable with. Many makers share revenue to build trust, while keeping customer data and anything confidential private.'],
                ['How often should I post when building in public?', 'A few times a week is a good rhythm for short posts, plus a longer weekly or monthly update. Consistency matters more than volume.'],
            ],
        ],
        [
            'slug' => 'how-to-find-beta-testers',
            'title' => 'How to Find Beta Testers for Your App or SaaS (and Get Useful Feedback)',
            'seo_title' => 'How to Find Beta Testers for Your App or SaaS',
            'description' => 'Where to find beta testers for an app or SaaS, how to recruit the right people, what to ask them, and how to turn beta feedback into a better launch.',
            'excerpt' => 'The right beta testers find the bugs and confusing screens before your launch does. Here is where to find them, how to pick them, and how to get feedback you can actually use.',
            'published' => '2026-11-29',
            'image_alt' => 'A small team gathered around a computer screen in a bright office',
            'faq' => [
                ['How many beta testers do I need?', 'For early usability feedback, 5 to 15 engaged testers find most of the big problems. For a larger public beta that tests stability and demand, aim for 50 to a few hundred.'],
                ['Should I pay beta testers?', 'Usually not in money. Offer early access, a lifetime discount, a free plan or a public thank-you. Paid testers can be useful for specific usability studies, but they are less likely to be real future customers.'],
                ['Where can I find beta testers for free?', 'Your own network and waitlist, communities where your target users spend time, startup directories for early-stage products like BetaList, and launch boards like RankedLaunch.'],
                ['How long should a beta last?', 'Long enough to test the core workflow several times, usually two to eight weeks. Set an end date so testers know when to give feedback and you know when to launch.'],
            ],
        ],
        [
            'slug' => 'quiz-funnel-lead-generation',
            'title' => 'Quiz Funnels: How to Turn Website Visitors Into Leads With Quizzes and Calculators',
            'seo_title' => 'Quiz Funnels: Turn Website Visitors Into Leads',
            'description' => 'How quiz funnels, product recommenders and instant calculators turn website visitors into qualified leads, with examples, best practices and a no-code tool.',
            'excerpt' => 'Most visitors leave without filling in a contact form. A 30-second quiz or instant price gives them an answer and gives you their email and needs. Here is how quiz funnels work and how to build one.',
            'published' => '2026-11-29',
            'image_alt' => 'A hand ticking boxes on a checklist on a tablet screen',
            'faq' => [
                ['What is a quiz funnel?', 'A quiz funnel is a short interactive quiz on your website that asks visitors a few questions, gives them a personal result such as a product match or score, and invites them to leave their email to get it. Every lead arrives with their answers attached.'],
                ['Do quiz funnels convert better than contact forms?', 'They usually get far more visitors to engage, because people get something useful back right away instead of waiting for a reply. The leads are also warmer, since you already know their needs, budget or timeline.'],
                ['Can I add a quiz to Shopify or WordPress without coding?', 'Yes. Tools like ClickVerve let you build quizzes and calculators from templates in the browser and embed them on Shopify, WordPress, Webflow, Wix, Squarespace or share them as a link.'],
                ['How many questions should a lead generation quiz have?', 'Keep it short: around 4 to 8 questions that take under a minute. Ask only what you need to give a useful result and to qualify the lead.'],
            ],
        ],
        [
            'slug' => 'listen-to-philippine-radio-online',
            'title' => 'How to Listen to Philippine Radio Online: FM and AM Stations, Free and Live',
            'seo_title' => 'Listen to Philippine Radio Online (FM & AM, Free)',
            'description' => 'How to listen to Philippine FM and AM radio stations live online for free, from Manila to Cebu and Davao, on your phone or computer, wherever you are in the world.',
            'excerpt' => 'Missing your favorite station from home? Here is how to stream Philippine FM, AM and online radio live, for free, from anywhere, including a map with 900+ stations across Luzon, Visayas and Mindanao.',
            'published' => '2026-11-29',
            'image_alt' => 'A wall of stacked vintage radios with glowing dials',
            'faq' => [
                ['Can I listen to Philippine radio stations online for free?', 'Yes. Many Philippine FM, AM and online stations stream live on the internet. FilRadio collects 900+ of them on one map, free and without an account.'],
                ['Can I listen to Philippine radio from abroad?', 'Yes. Online streams work anywhere with an internet connection, which is why they are popular with OFWs and Filipinos living overseas.'],
                ['How do I find a radio station from my province?', 'On FilRadio, stations are pinned on a map of the Philippines. Tap your city or province to see the stations that broadcast from there, or search by station name, city or genre.'],
                ['Does online radio use a lot of mobile data?', 'Audio streams use much less data than video. An hour of radio typically uses tens of megabytes, depending on the station’s stream quality.'],
            ],
        ],
        [
            'slug' => 'rice-store-management-app',
            'title' => 'How to Manage a Bigasan: Rice Store Inventory, Pricing and Utang Made Simple',
            'seo_title' => 'Bigasan Management: Rice Store Inventory & Utang App',
            'description' => 'How to run a bigasan (rice store) in the Philippines: rice stock by kilo, pack and sack, retail and wholesale pricing, and a clean utang ledger.',
            'excerpt' => 'Rice moves by the kilo, the pack and the sack, sold retail and wholesale, often on utang. Here is how to keep stock, prices and balances straight without five notebooks.',
            'published' => '2026-11-29',
            'image_alt' => 'Open sacks of different rice varieties with price signs at a rice store',
            'faq' => [
                ['How do I track rice inventory by kilo and by sack?', 'Use one stock number per rice variety and let every sale deduct from it, whether you sell 2 kilos, a 5 kg pack or a 25 kg sack. MyBigasan does this automatically, so kilos, packs and sacks always add up.'],
                ['How do I keep track of utang in a rice store?', 'Keep a running ledger per customer where every charge and partial payment is logged. When an utang sale also updates the customer balance in the same step, the amount you quote is always the amount they owe.'],
                ['Is there a free app for bigasan owners?', 'MyBigasan is free to start, with up to 5 products on the free plan. It runs in the browser on the phone you already have, with Google sign-in and no card needed.'],
                ['Can a bigasan app replace official receipts?', 'No. Apps like MyBigasan are for tracking stock, sales and utang. You still handle your own DTI and BIR requirements.'],
            ],
        ],
        [
            'slug' => 'pickleball-club-management-software',
            'title' => 'Pickleball Club Management: How to Run Court Bookings, Open Play and Memberships',
            'seo_title' => 'Pickleball Club Management Software: A Guide',
            'description' => 'How to run a pickleball club: court bookings, fair open play rotations, coaching clinics, memberships and payments, and what to look for in software.',
            'excerpt' => 'Pickleball is growing fast, and so are the queues on the fence. Here is how clubs keep courts full, open play fair and payments simple, and what to look for in pickleball club management software.',
            'published' => '2026-11-29',
            'image_alt' => 'A red pickleball paddle and yellow pickleballs on a blue court',
            'faq' => [
                ['What is pickleball club management software?', 'It is software that handles the daily running of a pickleball club or facility: court bookings, open play queues, coaching and clinics, memberships and payments, usually in one dashboard for owners, staff, coaches and players.'],
                ['How do you run open play fairly?', 'Use a check-in queue that rotates groups onto courts by wait time or skill level, with a play-time limit per game. When players can see the queue, there are far fewer arguments than with paddle stacks.'],
                ['How should I price pickleball court bookings?', 'Most clubs use peak and off-peak rates, with lower prices for members than for guests and drop-ins. Recurring weekly bookings and waitlists help fill quiet hours.'],
                ['Is there a free trial of MyPickleball?', 'Yes. MyPickleball offers a 14-day free trial with no credit card, and clubs can go live the same day.'],
            ],
        ],
        [
            'slug' => 'sari-sari-store-inventory-app',
            'title' => 'Sari-Sari Store Inventory App: How to Track Sales, Utang and Stock From Your Phone',
            'seo_title' => 'Sari-Sari Store App: Track Sales, Utang and Stock',
            'description' => 'How sari-sari, grocery and convenience store owners can track sales, utang, stock, GCash and e-load from their phone, even offline, and stop relying on the notebook.',
            'excerpt' => 'You sell one sachet at a time, know your suki by name, and half the day goes to utang, load and GCash. Here is how a store app keeps all of it in one place, even when the signal drops.',
            'published' => '2026-11-29',
            'image_alt' => 'A small neighborhood store with snacks and goods hanging and stacked on shelves',
            'faq' => [
                ['What is the best app for a sari-sari store?', 'Look for an app built for tindahan, not supermarkets: fast checkout, utang per customer, stock with low-stock alerts, GCash and e-load tracking, and offline sales. MyTindahan is made for exactly that.'],
                ['Can a sari-sari store app work without internet?', 'MyTindahan saves sales on your phone when there is no signal and syncs them when you are back online.'],
                ['How do I track utang in my sari-sari store?', 'Keep a running tab per customer with every charge and payment logged. A digital lista means nothing is forgotten and you always know who owes what.'],
                ['Is MyTindahan free?', 'There is a free Starter plan, and a 7-day free trial of the Growth features with no credit card needed.'],
            ],
        ],
        [
            'slug' => 'offline-pos-for-sari-sari-store',
            'title' => 'Offline POS for Sari-Sari and Grocery Stores: Keep Selling Through Brownouts',
            'seo_title' => 'Offline POS System for Sari-Sari & Grocery Stores',
            'description' => 'Why sari-sari, grocery and convenience stores in the Philippines need an offline POS, what features matter (utang, GCash, sukli, stock) and how to choose one.',
            'excerpt' => 'Brownout, no signal, long line at the counter. An offline POS keeps every sale, utang and GCash cash-in recorded on your own computer. Here is what to look for and how to choose one.',
            'published' => '2026-11-29',
            'image_alt' => 'A cashier tapping a touchscreen point of sale terminal at a store counter',
            'faq' => [
                ['What is an offline POS?', 'An offline POS runs and saves everything on the computer at your counter, so you can sell, compute sukli, record utang and print reports without an internet connection.'],
                ['What is the best POS for a sari-sari store in the Philippines?', 'Choose one that handles how tindahan actually sell: barcode and name search, sukli, utang at checkout, GCash and Maya, stock and expiry, and shift closing. MyTindahan POS is built for this and runs fully offline on Windows.'],
                ['Does MyTindahan POS need internet?', 'No. It runs on Windows 10 and 11 and works without internet. If you have a connection, it is only used to check for updates.'],
                ['Can I try MyTindahan POS before buying?', 'Yes. There is a 7-day free trial with every feature and no sign-up, and you can choose a yearly or lifetime license after.'],
            ],
        ],
        [
            'slug' => 'crm-for-freelancers',
            'title' => 'CRM for Freelancers: Manage Leads, Clients, Projects and Invoices in One Place',
            'seo_title' => 'CRM for Freelancers and Small Agencies: A Guide',
            'description' => 'What a CRM for freelancers and small agencies should do: leads, clients, proposals, projects and invoices in one connected workspace, and how to choose.',
            'excerpt' => 'Client work is spread across inboxes, spreadsheets, project boards and invoicing tools. Here is how freelancers and small agencies bring leads, clients, projects, proposals and invoices into one flow.',
            'published' => '2026-11-29',
            'image_alt' => 'A freelancer wearing headphones working at a desk with a large monitor',
            'faq' => [
                ['Do freelancers need a CRM?', 'Once you juggle more than a handful of leads and clients, yes. A simple CRM stops leads from slipping through, keeps every client’s history in one place and makes sure invoices are sent and paid.'],
                ['What is the best CRM for freelancers?', 'One that covers the whole flow without enterprise complexity: a lead pipeline, client pages, proposals, projects and invoices that connect to each other. tarsiflow is built for freelancers and small agencies in exactly this way.'],
                ['Can a CRM handle proposals and invoices too?', 'Some can. In tarsiflow, an accepted proposal becomes an invoice in one click, and a won lead becomes a client and a project.'],
                ['Is there a free trial of tarsiflow?', 'Yes. tarsiflow has a 14-day free trial with no card needed, and setup takes about two minutes.'],
            ],
        ],
        [
            'slug' => 'free-online-tools-for-developers',
            'title' => '88+ Free Online Tools for Developers, SEO, Marketing and Design (No Sign-Up)',
            'seo_title' => 'Free Online Tools for Developers, SEO & Marketing',
            'description' => 'Free online tools for developers, SEO, marketing and design: JSON formatter, regex tester, meta tag generator, UTM builder, PDF tools. No sign-up.',
            'excerpt' => 'Formatting JSON, testing a regex, generating meta tags, building a UTM link, merging PDFs: small jobs that should take seconds. Here are the free browser tools worth bookmarking, all in one place.',
            'published' => '2026-11-29',
            'image_alt' => 'Close-up of colorful source code on a computer monitor',
            'faq' => [
                ['Are these online tools really free?', 'Yes. Zendz Tools offers 88+ tools for developers, SEO, marketing and design for free, with no sign-up required.'],
                ['What are the most useful free tools for developers?', 'Everyday favorites include a JSON formatter, regex tester, JWT decoder, Base64 and URL encoders, UUID and hash generators, a cron expression parser and a JSON to TypeScript converter.'],
                ['Which free SEO tools should I use for a new website?', 'Start with a meta tag generator, Open Graph and Twitter Card generators, a SERP preview, a schema markup generator, and robots.txt and XML sitemap generators.'],
                ['Is it safe to paste data into online tools?', 'Avoid pasting secrets such as passwords, private keys or production tokens into any online tool. For everyday data like sample JSON or public URLs, browser-based tools are a quick and practical option.'],
            ],
        ],
        [
            'slug' => 'how-to-do-the-ai-zombie-trend',
            'title' => 'How to Do the AI Zombie Trend: Make Your Own Zombie Love Story Video',
            'seo_title' => 'How to Do the AI Zombie Trend (Zombie Love Story)',
            'description' => 'How to do the viral AI zombie trend from TikTok and Reels: turn two photos into a 15-second zombie love story video with your partner, family, best friend or pet.',
            'excerpt' => 'One of you has turned. The other cannot pull the trigger. Here is what the viral AI zombie love story trend is and how to make your own video from just two photos, no prompts or editing needed.',
            'published' => '2026-11-29',
            'image_alt' => 'Silhouetted figures walking through thick fog under street lights at night',
            'faq' => [
                ['What is the AI zombie trend?', 'It is a short AI video format, also called the zombie love story or zombie hug trend. One person has turned into a zombie, the other raises a gun but cannot fire, lowers it and opens their arms, and the embrace cuts to a happy memory of the two of them.'],
                ['How do I make a zombie trend video?', 'With Zombie Trend, upload two photos: the person who turns (a partner, family member, best friend or pet) and yourself. Pick who turns and a format, and the AI creates the video for you.'],
                ['Can I do the zombie trend with my dog or cat?', 'Yes. The zombie pet version is one of the most popular. Upload a clear photo of your pet as the one who turns and a photo of yourself.'],
                ['What format is the zombie trend video?', 'Zombie Trend creates a 15-second video in 9:16 for TikTok, Instagram Reels and YouTube Shorts, or 16:9 for a wider cut.'],
            ],
        ],
    ];

    /**
     * All published posts, newest first. Posts with a future date go live by themselves at 00:00 UTC that day.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        return $this->everything()->reject(fn (array $post) => $post['published']->isFuture())->values();
    }

    /**
     * Written but not out yet, next one first. Only admins can open these.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function scheduled(): Collection
    {
        return $this->everything()->filter(fn (array $post) => $post['published']->isFuture())->reverse()->values();
    }

    /** The guide for this week's newsletter: a new one if it came out in the last week, otherwise the daily pick. */
    public function guideOfTheWeek(): ?array
    {
        $newest = $this->all()->first();

        return $newest && $newest['published']->gte(today()->subDays(6)) ? $newest : $this->featured(1)->first();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function everything(): Collection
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
     * Guides for the homepage hero: maker topics only, moving on by one each day so every guide gets a turn.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function featured(int $count = 3): Collection
    {
        $pool = $this->all()->whereIn('topic', ['Launch', 'Growth', 'Marketing', 'Product'])->sortBy('slug')->values();
        $offset = $pool->isEmpty() ? 0 : intdiv(today()->timestamp, 86400) % $pool->count();

        return $pool->slice($offset)->concat($pool->take($offset))->take($count)
            ->map(fn (array $post): array => $post + ['minutes' => $this->readingMinutes($post)])
            ->values();
    }

    /**
     * Topics in display order, with how many posts each has.
     *
     * @return Collection<string, int>
     */
    public function topics(): Collection
    {
        $counts = $this->all()->countBy('topic');

        return collect([...array_values(self::TOPICS), 'Guides'])->unique()
            ->mapWithKeys(fn (string $topic) => [$topic => $counts[$topic] ?? 0])
            ->filter();
    }

    /** Minutes to read a post's body at 230 words a minute, cached until the post's view file changes. */
    public function readingMinutes(array $post): int
    {
        $path = resource_path('views/blog/posts/'.$post['slug'].'.blade.php');
        $key = $post['slug'].':'.@filemtime($path);

        // One cache read per request for every post, instead of one per post.
        $this->readingMinutes ??= Cache::get('blog-minutes', []);

        if (! isset($this->readingMinutes[$key])) {
            $this->readingMinutes[$key] = max(1, (int) round(str_word_count(strip_tags(view($post['view'])->render())) / 230));
            Cache::forever('blog-minutes', $this->readingMinutes);
        }

        return $this->readingMinutes[$key];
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
            'topic' => self::TOPICS[$post['slug']] ?? 'Guides',
        ];
    }
}
