@props([
    'title' => null,
    'description' => config('rankedlaunch.tagline').' A daily ranked launch board for indie makers and startups.',
    'image' => null,
    'noindex' => false,
    'ogType' => 'website',
    'bodyClass' => '',
])
@php
    // Keep titles under ~60 characters so Google doesn't cut them off.
    $fullTitle = match (true) {
        ! $title => 'RankedLaunch · Launch your product. Climb the ranks.',
        mb_strlen($title) + 15 <= 60 => "$title · RankedLaunch",
        default => $title,
    };
    $me = auth()->user();
    $unreadCount = $me ? $me->unreadNotifications()->count() : 0;
    $recentNotifications = $me ? $me->notifications()->limit(6)->get() : collect();
    // Every category for the footer, grouped (cached; the list rarely changes).
    $footerCategories = \Illuminate\Support\Facades\Cache::remember('footer-categories', 600, fn () => \App\Models\Category::orderBy('sort')
        ->get(['name', 'slug', 'group'])
        ->groupBy(fn ($c) => $c->group ?: 'More')
        ->map(fn ($items) => $items->map(fn ($c) => ['name' => $c->name, 'url' => route('category', $c->slug)])->all())
        ->all());

    // Header numbers (cached a minute): today's launches and every live app.
    $header = \Illuminate\Support\Facades\Cache::remember('header-stats:'.today()->toDateString(), 60, fn () => [
        'today' => \App\Models\Product::launched()->whereDate('launch_date', today())->count(),
        'apps' => \App\Models\Product::live()->count(),
        'forSale' => \App\Models\SaleListing::open()->count(),
    ]);
    $hoursLeft = (int) floor(now('UTC')->diffInHours(today('UTC')->addDay()));

    $accountLinks = $me ? array_values(array_filter([
        ['My launches', route('dashboard').'#launches', 'grid'],
        ['Your upvotes', route('dashboard').'#upvotes', 'chevron-up'],
        ['Makers you follow', $me->profileUrl().'#following', 'users'],
        ['Saved apps', $me->profileUrl().'#saved', 'bookmark'],
        ['Public profile', $me->profileUrl(), 'user'],
        ['Account settings', route('account'), 'code'],
        $me->is_admin ? ['Admin', route('admin.index'), 'shield'] : null,
    ])) : [];
    // Makers who left checkout, or who only launched for free, get one Pro link in their menu.
    $proPrompt = match (true) {
        ! $me || ! $paymentsAvailable => null,
        $me->payments()->unfinished()->exists() => ['Finish payment', route('dashboard').'#finish-payment'],
        $me->products()->whereNull('source')->where('plan', 'free')->whereIn('status', ['pending', 'approved'])->exists() => ['Upgrade to Pro', route('pricing')],
        default => null,
    };

    // Header menus: each has links (icon, title, one-line description) and an optional row of quick links.
    $menus = [
        [
            'label' => 'Launches',
            'active' => request()->routeIs('home', 'home.day', 'upcoming', 'rankings', 'winners', 'leaderboard'),
            'links' => [
                ['Today', route('home'), 'flame', 'Today’s ranked launch board'],
                ['Upcoming', route('upcoming'), 'calendar', 'Launches coming up. Get a reminder'],
                ['Rankings', route('rankings'), 'trophy', 'Top launches of the week, month and year'],
                ['Winners', route('winners'), 'medal', 'Award winners of each day, week and month'],
                ['Makers', route('leaderboard'), 'users', 'The most upvoted makers'],
            ],
            'quick' => [
                ['This week', route('rankings', 'week')],
                ['This month', route('rankings', 'month')],
                ['All time', route('rankings', 'all-time')],
            ],
        ],
        [
            'label' => 'Discover',
            'active' => request()->routeIs('discover', 'alternatives', 'category', 'for-sale'),
            'links' => array_values(array_filter([
                ['All apps', route('discover'), 'grid', 'Browse every launch and listing'],
                ['Surprise me', route('surprise'), 'eye', 'Open a random app few people have seen'],
                ($header['forSale'] ?? 0) > 0 ? ['Apps for sale', route('for-sale'), 'link', 'Buy a working app from its maker'] : null,
            ])),
            'categories' => collect($footerCategories)->flatten(1)->take(12)->all(),
        ],
        [
            'label' => 'Resources',
            'active' => request()->routeIs('blog.*', 'how-it-works', 'launch', 'about'),
            'links' => [
                ['Blog', route('blog.index'), 'message', 'Launch and growth guides for makers'],
                ['How it works', route('how-it-works'), 'chart', 'Voting, rankings and awards explained'],
                ['Why launch here', route('launch'), 'send', 'What a launch on RankedLaunch gets you'],
            ],
            'quick' => collect(['Launch', 'Growth', 'Marketing', 'Product'])
                ->map(fn ($topic) => [$topic, route('blog.index', ['topic' => $topic])])->all(),
        ],
    ];
    $pricingLink = $paymentsAvailable ? ['Pricing', route('pricing'), request()->routeIs('pricing')] : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="google-site-verification" content="jcJFUDnx5PLJtYzhMe1cpHD-7qkJZkHISpVwj9y7Qn4" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}{{ request()->integer('page') > 1 ? '?page='.request()->integer('page') : '' }}">
    <link rel="alternate" type="application/rss+xml" title="RankedLaunch launches" href="{{ route('feed') }}">
    <link rel="alternate" type="text/plain" title="LLM guide" href="{{ url('/llms.txt') }}">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    @if ($noindex)<meta name="robots" content="noindex">@endif

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="RankedLaunch">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $image ?? route('og.site') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@rankedlaunch">

    <meta name="theme-color" content="#f2f2f7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

    <script>document.documentElement.classList.add('js')</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($plausible = config('rankedlaunch.analytics.plausible_domain'))
        <script defer data-domain="{{ $plausible }}" src="https://plausible.io/js/script.outbound-links.js"></script>
    @elseif (config('rankedlaunch.analytics.umami_src'))
        <script defer src="{{ config('rankedlaunch.analytics.umami_src') }}" data-website-id="{{ config('rankedlaunch.analytics.umami_website_id') }}"></script>
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-screen font-sans {{ $bodyClass }}" @auth data-user-tz="{{ auth()->user()->timezone }}" data-tz-url="{{ route('account.timezone') }}" @endauth>
    @if ($pricing->promoActive() && ! request()->routeIs('checkout*', 'admin*'))
        <x-promo-marquee :pricing="$pricing" />
    @endif
    <header class="nav-bar sticky top-0 z-40">
        <div class="mx-auto grid h-15 max-w-[90rem] grid-cols-[1fr_auto_1fr] items-center gap-2 px-4 sm:gap-6 sm:px-6">
            <div class="flex min-w-0 items-center gap-4 justify-self-start">
                <a href="{{ route('home') }}" class="logo-link text-ink" aria-label="RankedLaunch home">
                    <x-logo />
                </a>
                @if ($header['today'] > 0)
                    <a href="{{ route('home') }}#top-charts" class="hidden items-center gap-1.5 whitespace-nowrap rounded-full bg-fill px-3 py-1.5 text-xs font-medium text-ink-2 transition-colors hover:text-ink xl:inline-flex">
                        <span class="font-semibold tabular-nums text-ink">{{ $header['today'] }} live today</span> · {{ $hoursLeft > 0 ? $hoursLeft.'h left' : 'last hour' }} to vote
                    </a>
                @endif
            </div>

            {{-- Desktop menus: open on hover, focus or click (see [data-nav-menu] in app.js and .nav-menu in app.css) --}}
            <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                @foreach ($menus as $menu)
                    <div class="nav-menu" data-nav-menu>
                        <button type="button" class="nav-trigger {{ $menu['active'] ? 'is-active' : '' }}" aria-expanded="false" aria-haspopup="true">
                            {{ $menu['label'] }}
                            <x-icon name="chevron-up" :size="13" :stroke="2.25" class="nav-chevron" />
                        </button>
                        <div class="nav-panel {{ isset($menu['categories']) ? 'nav-panel-wide' : '' }}">
                            <div class="nav-panel-inner">
                                <div class="grid gap-0.5">
                                    @foreach ($menu['links'] as [$label, $href, $icon, $hint])
                                        <a href="{{ $href }}" class="nav-item">
                                            <span class="nav-item-icon"><x-icon :name="$icon" :size="17" /></span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
                                                <span class="block text-xs leading-snug text-ink-2">{{ $hint }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                                @if (! empty($menu['categories']))
                                    <div class="mt-2 border-t border-line px-3 pt-3">
                                        <p class="text-[0.6875rem] font-semibold uppercase tracking-wide text-ink-3">Categories</p>
                                        <div class="mt-2 grid grid-cols-3 gap-x-4 gap-y-1">
                                            @foreach ($menu['categories'] as $category)
                                                <a href="{{ $category['url'] }}" class="truncate py-1 text-sm text-ink-2 hover:text-ink">{{ $category['name'] }}</a>
                                            @endforeach
                                        </div>
                                        <a href="{{ route('discover') }}" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-ink hover:underline">All categories <x-icon name="arrow-right" :size="12" :stroke="2.25" /></a>
                                    </div>
                                @endif
                                @if (! empty($menu['quick']))
                                    <div class="mt-2 flex flex-wrap gap-1.5 border-t border-line px-3 pt-3">
                                        @foreach ($menu['quick'] as [$label, $href])
                                            <a href="{{ $href }}" class="rounded-full bg-fill px-2.5 py-1 text-xs font-medium text-ink-2 hover:text-ink">{{ $label }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                @if ($pricingLink)
                    <a href="{{ $pricingLink[1] }}" @if ($pricingLink[2]) aria-current="page" @endif class="nav-trigger {{ $pricingLink[2] ? 'is-active' : '' }}">{{ $pricingLink[0] }}</a>
                @endif
            </nav>

            <div class="col-start-3 flex items-center justify-end gap-1.5 sm:gap-3">
                <a href="{{ route('discover') }}" data-search-open class="hidden size-9 shrink-0 place-items-center rounded-full text-ink-2 transition-colors hover:bg-fill hover:text-ink min-[420px]:grid xl:flex xl:w-44 xl:items-center xl:justify-start xl:gap-2 xl:bg-fill xl:px-3.5" aria-label="Search apps" title="Search (Ctrl+K)">
                    <x-icon name="search" :size="18" class="shrink-0 xl:!size-4" />
                    <span class="hidden truncate text-sm xl:inline">Search {{ number_format($header['apps']) }} apps</span>
                </a>
                @auth
                    <div class="relative" data-popover>
                        <button type="button" class="relative grid size-9 place-items-center rounded-full text-ink-2 transition-colors hover:bg-fill hover:text-ink" data-popover-toggle data-read-url="{{ $unreadCount ? route('notifications.read') : '' }}" aria-expanded="false" aria-label="Notifications{{ $unreadCount ? ' ('.$unreadCount.' unread)' : '' }}">
                            <x-icon name="bell" :size="18" />
                            @if ($unreadCount)
                                <span data-unread class="absolute top-1 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-[var(--accent)] px-1 text-[0.625rem] font-bold leading-none text-white tabular-nums">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                            @endif
                        </button>
                        <div hidden data-popover-panel class="card absolute top-11 -right-2 z-50 w-[min(22rem,calc(100vw-2rem))] overflow-hidden !shadow-xl">
                            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                                <span class="text-sm font-semibold">Notifications</span>
                                <a href="{{ route('notifications') }}" class="text-xs font-medium text-ink-2 hover:text-ink">See all</a>
                            </div>
                            @forelse ($recentNotifications as $n)
                                @include('partials.notification', ['n' => $n, 'compact' => true])
                            @empty
                                <p class="px-4 py-8 text-center text-sm text-ink-2">Nothing yet. Replies, comments and upvotes on your launches show up here.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="relative hidden sm:block" data-popover>
                        <button type="button" class="relative flex items-center rounded-full" data-popover-toggle aria-expanded="false" aria-label="Your account">
                            <x-avatar :user="$me" class="size-8 text-xs" />
                            @if ($proPrompt && $proPrompt[0] === 'Finish payment')
                                <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-[var(--accent)] ring-2 ring-[var(--surface)]"></span>
                            @endif
                        </button>
                        <div hidden data-popover-panel class="card absolute top-11 right-0 z-50 w-60 overflow-hidden p-1.5 !shadow-xl">
                            <a href="{{ route('dashboard') }}" class="mb-1 block border-b border-line px-3 pt-2 pb-3">
                                <span class="block truncate text-sm font-semibold">{{ $me->name }}</span>
                                <span class="block text-xs text-ink-2">Go to dashboard</span>
                            </a>
                            @include('partials.account-menu', ['itemClass' => 'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-ink-2 transition-colors hover:bg-fill hover:text-ink'])
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden whitespace-nowrap text-sm font-medium text-ink hover:text-ink-2 sm:inline">Sign in</a>
                @endauth
                <a href="{{ route('submit') }}" class="btn btn-primary btn-sm shrink-0" aria-label="Launch your product"><span>Launch<span class="hidden sm:inline"> your product</span></span></a>
                <button type="button" class="grid size-9 place-items-center rounded-full text-ink lg:hidden" data-menu-toggle="mobile-menu" aria-expanded="false" aria-label="Menu">
                    <x-icon name="menu" :size="20" />
                </button>
            </div>
        </div>

        <div id="mobile-menu" hidden class="max-h-[calc(100dvh-3.75rem)] overflow-y-auto border-t border-line px-4 pb-4 lg:hidden">
            <form method="GET" action="{{ route('discover') }}" class="relative pt-4" role="search">
                <x-icon name="search" :size="16" class="pointer-events-none absolute top-[1.625rem] left-3.5 text-ink-2" />
                <label for="mobile-search" class="sr-only">Search tools</label>
                <input id="mobile-search" name="q" placeholder="Search tools" class="input !h-10 !pl-10">
            </form>
            <nav class="flex flex-col py-2" aria-label="Main">
                @foreach ($menus as $menu)
                    <details class="mobile-section border-b border-line" @if ($menu['active']) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-[0.9375rem] font-semibold">
                            {{ $menu['label'] }}
                            <x-icon name="chevron-up" :size="15" :stroke="2.25" class="mobile-chevron text-ink-3" />
                        </summary>
                        <div class="grid gap-0.5 pb-3">
                            @foreach ($menu['links'] as [$label, $href, $icon])
                                <a href="{{ $href }}" class="flex items-center gap-3 rounded-xl px-1 py-2 text-[0.9375rem] font-medium text-ink-2">
                                    <span class="nav-item-icon !size-8"><x-icon :name="$icon" :size="15" /></span>{{ $label }}
                                </a>
                            @endforeach
                            @foreach (array_merge($menu['quick'] ?? [], array_map(fn ($c) => [$c['name'], $c['url']], array_slice($menu['categories'] ?? [], 0, 8))) as [$label, $href])
                                @if ($loop->first)<div class="mt-1 flex flex-wrap gap-1.5 px-1">@endif
                                <a href="{{ $href }}" class="rounded-full bg-fill px-2.5 py-1 text-xs font-medium text-ink-2">{{ $label }}</a>
                                @if ($loop->last)</div>@endif
                            @endforeach
                        </div>
                    </details>
                @endforeach
                @if ($pricingLink)
                    <a href="{{ $pricingLink[1] }}" class="border-b border-line py-3 text-[0.9375rem] font-semibold">{{ $pricingLink[0] }}</a>
                @endif
                @auth
                    <a href="{{ route('dashboard') }}" class="py-2.5 text-[0.9375rem] font-medium text-ink-2">Dashboard</a>
                    <a href="{{ route('notifications') }}" class="py-2.5 text-[0.9375rem] font-medium text-ink-2">Notifications @if ($unreadCount)<span class="tabular-nums text-[var(--accent)]">{{ $unreadCount }}</span>@endif</a>
                    @include('partials.account-menu', ['itemClass' => 'flex items-center gap-2.5 py-2.5 text-[0.9375rem] font-medium text-ink-2'])
                @endauth
            </nav>
            <div class="flex gap-2">
                <a href="{{ route('submit') }}" class="btn btn-primary flex-1">Submit your product</a>
                @guest<a href="{{ route('login') }}" class="btn btn-secondary">Sign in</a>@endguest
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="mx-auto max-w-[90rem] px-4 pt-5 sm:px-6">
            <div class="card flex items-center gap-3 px-4 py-3 text-sm font-medium">
                <x-icon name="check" :size="18" :stroke="2" />
                {{ session('status') }}
            </div>
        </div>
    @endif

    <main>
        {{ $slot }}
    </main>

    @include('partials.pro-ribbon')

    <footer class="mt-24 border-t border-line" data-site-footer>
        @if ($footerCategories)
            <nav class="mx-auto max-w-[90rem] border-b border-line px-4 py-12 sm:px-6" aria-label="All categories">
                <div class="flex items-baseline justify-between gap-4">
                    <p class="text-sm font-semibold">Browse all categories</p>
                    <a href="{{ route('discover') }}" class="text-xs font-medium text-ink-2 hover:text-ink">Discover everything</a>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-x-6 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($footerCategories as $group => $items)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-3">{{ $group }}</p>
                            <ul class="mt-3 space-y-1.5 text-sm text-ink-2">
                                @foreach ($items as $item)
                                    <li><a class="hover:text-ink" href="{{ $item['url'] }}">{{ $item['name'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </nav>
        @endif
        <div class="mx-auto grid grid-cols-1 max-w-[90rem] gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <x-logo />
                <p class="mt-3 max-w-xs text-sm text-ink-2">A daily ranked launch board for indie makers. Get seen, get votes, get a backlink that lasts.</p>
            </div>
            <div>
                <p class="text-sm font-semibold">Discover</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-2">
                    <li><a class="hover:text-ink" href="{{ route('home') }}">Today’s launches</a></li>
                    <li><a class="hover:text-ink" href="{{ route('upcoming') }}">Upcoming launches</a></li>
                    <li><a class="hover:text-ink" href="{{ route('leaderboard') }}">Maker leaderboard</a></li>
                    <li><a class="hover:text-ink" href="{{ route('discover') }}">Discover tools</a></li>
                    <li><a class="hover:text-ink" href="{{ route('rankings', 'week') }}">Top this week</a></li>
                    <li><a class="hover:text-ink" href="{{ route('rankings', 'month') }}">Top this month</a></li>
                    <li><a class="hover:text-ink" href="{{ route('rankings', 'all-time') }}">All time</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">Makers</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-2">
                    <li><a class="hover:text-ink" href="{{ route('launch') }}">Why launch here</a></li>
                    <li><a class="hover:text-ink" href="{{ route('how-it-works') }}">How launches work</a></li>
                    <li><a class="hover:text-ink" href="{{ route('blog.index') }}">Blog &amp; guides</a></li>
                    <li><a class="hover:text-ink" href="{{ route('submit') }}">Submit a product</a></li>
                    <li><a class="hover:text-ink" href="{{ route('pricing') }}">Pricing</a></li>
                    <li><a class="hover:text-ink" href="{{ route('dashboard') }}">Dashboard</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">Follow</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-2">
                    <li><a class="inline-flex items-center gap-2 hover:text-ink" href="https://x.com/rankedlaunch" rel="noopener" target="_blank"><x-brand name="x" :size="14" /> @rankedlaunch</a></li>
                    <li><a class="hover:text-ink" href="{{ route('feed') }}">RSS feed</a></li>
                    <li><a class="hover:text-ink" href="{{ route('about') }}">About</a></li>
                </ul>
            </div>
        </div>
        <div class="mx-auto flex max-w-[90rem] flex-wrap items-center gap-x-5 gap-y-2 px-4 pb-10 text-xs text-ink-2 sm:px-6">
            <span>© {{ date('Y') }} RankedLaunch</span>
            <a class="hover:text-ink" href="{{ route('terms') }}">Terms</a>
            <a class="hover:text-ink" href="{{ route('privacy') }}">Privacy</a>
            <a class="hover:text-ink" href="{{ route('refunds') }}">Refunds</a>
            <a class="hover:text-ink" href="mailto:{{ config('rankedlaunch.contact_email') }}">Contact</a>
        </div>
    </footer>
    <x-search-palette />
    @if (config('rankedlaunch.chat_enabled') && ! request()->routeIs('admin*', 'checkout*') && request()->route())
        <x-chat-widget />
    @endif
</body>
</html>
