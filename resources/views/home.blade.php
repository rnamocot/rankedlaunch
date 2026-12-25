<x-layout body-class="ios">
    <x-slot:head>
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'Organization', '@id' => url('/').'#org', 'name' => 'RankedLaunch', 'url' => url('/'), 'logo' => url('/apple-touch-icon.png'), 'sameAs' => ['https://x.com/rankedlaunch']],
                ['@type' => 'WebSite', '@id' => url('/').'#site', 'name' => 'RankedLaunch', 'url' => url('/'), 'publisher' => ['@id' => url('/').'#org'], 'potentialAction' => ['@type' => 'SearchAction', 'target' => route('discover').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
                ['@type' => 'ItemList', 'name' => 'Products launching today', 'itemListElement' => $today->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('product', $p), 'name' => $p->name])->all()],
            ],
        ]" />
    </x-slot:head>
    @php
        $faces = $today->concat($week)->unique('id')->take(4);
        $spots = $spotlight['products'] ?? collect();
    @endphp

    @include('partials.home-rails')

    {{-- App Store "Today" header: small date, large title --}}
    <header class="mx-auto flex max-w-[90rem] items-end justify-between gap-4 px-4 pt-8 sm:px-6 sm:pt-10">
        <div class="intro">
            <p class="ios-date"><time datetime="{{ today()->toDateString() }}">{{ today()->format('l, F j') }}</time></p>
            <h1 class="ios-large-title">Today<span class="sr-only"> on RankedLaunch, the daily launch board for indie makers</span></h1>
        </div>
        @auth
            <a href="{{ route('dashboard') }}" class="mb-1 shrink-0" aria-label="Your dashboard">
                <x-avatar :user="auth()->user()" class="size-10 text-sm" />
            </a>
        @else
            <a href="{{ route('submit') }}" class="btn btn-secondary btn-sm mb-1.5 hidden shrink-0 sm:inline-flex">Launch</a>
        @endauth
    </header>

    {{-- Story cards --}}
    <section class="mx-auto mt-5 grid max-w-[90rem] grid-cols-1 gap-5 px-4 sm:px-6 lg:grid-cols-3">
        {{-- The pitch, over the particle network --}}
        <article class="story-card relative isolate flex flex-col justify-between gap-10 p-6 sm:p-8 lg:col-span-2" data-reveal>
            {{-- Particles only: the spotlight card beside it already shows the featured app --}}
            <x-hero-backdrop :fade="false" />
            <div>
                <p class="story-eyebrow">The daily launch board for indie makers</p>
                <h2 class="display mt-3 !text-[clamp(2.25rem,5vw,3.5rem)]">Launch your product.<br><span class="text-ink-3">Climb the ranks.</span></h2>
                <p class="mt-4 max-w-lg text-[1.0625rem] leading-relaxed text-ink-2">
                    List your app today or pick your launch day. Get upvotes, early users, a backlink that lasts, and a badge to prove your rank.
                </p>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('submit') }}" class="btn btn-primary btn-lg !h-[3.25rem] min-[380px]:!pl-2.5 !pr-5">
                        @if ($faces->isNotEmpty())
                            <span class="hidden -space-x-2 min-[380px]:flex">
                                @foreach ($faces as $face)
                                    <span class="app-icon size-8 !rounded-[0.55rem] ring-2 ring-[#2a2a2c]"><img src="{{ $face->logoUrl() }}" alt=""></span>
                                @endforeach
                            </span>
                        @endif
                        <span class="ml-1">Launch your product</span>
                        <x-icon name="arrow-right" :size="16" :stroke="2" />
                    </a>
                    <a href="{{ route('discover') }}" class="btn btn-outline btn-lg">Explore apps</a>
                </div>
                <p class="mt-3 text-sm text-ink-2">Free to list. No card needed.</p>
            </div>

            <div class="flex flex-col gap-7">
                <x-flip-clock :to="today('UTC')->addDay()" label="Today’s voting closes in" />
                <dl class="grid grid-cols-2 gap-x-6 gap-y-5 min-[480px]:grid-cols-3">
                    @foreach ($heroStats as $key => [$label, $value])
                        <div class="hero-stat flex flex-col-reverse">
                            <dd class="flex items-center gap-2 text-[1.625rem] font-bold leading-none tabular-nums tracking-[-0.035em]">
                                @if ($key === 'live')<span class="live-dot" aria-hidden="true"></span>@endif
                                <span @if (in_array($key, ['live', 'today'])) data-presence="{{ $key }}" @endif data-countup="{{ $value }}">{{ number_format($value) }}</span>
                            </dd>
                            <dt class="mb-2">{{ $label }}</dt>
                        </div>
                    @endforeach
                </dl>
            </div>
        </article>

        {{-- Spotlight: up to 3 featured Pro launches slide through (ribbon, dots, auto every 6s); else today's #1 --}}
        @if ($spots->isNotEmpty())
            @php($isFeaturedSpot = $spotlight['accent'])
            {{-- Logo on a "stage" with slowly orbiting rings; featured adds a warm glow, border light and the ribbon (.spotlight in app.css) --}}
            <article class="story-card spotlight group relative isolate flex min-h-[28rem] flex-col {{ $isFeaturedSpot ? 'spotlight-featured' : '' }}" data-reveal
                     @if ($isFeaturedSpot) data-featured-spot aria-roledescription="carousel" aria-label="Featured apps" @endif>
                @if ($isFeaturedSpot)
                    <span class="featured-glow" aria-hidden="true"><span></span></span>
                    <span class="featured-ribbon spotlight-ribbon">Featured</span>
                @else
                    <div class="story-art" aria-hidden="true"><img src="{{ $spots->first()->logoUrl() }}" alt=""></div>
                @endif

                @foreach ($spots as $i => $spot)
                    @php($spotRank = $spot->dailyRank())
                    <div class="relative flex flex-1 flex-col" data-slide @if ($i > 0) hidden @endif
                         @if ($isFeaturedSpot) aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $spots->count() }}" @endif>
                        <a href="{{ route('product', $spot) }}" class="absolute inset-0 z-10" aria-label="{{ $spot->name }}"></a>

                        <div class="flex items-center justify-between gap-3 px-6 pt-6 sm:px-7 {{ $isFeaturedSpot ? 'justify-end' : '' }}">
                            @unless ($isFeaturedSpot)
                                <p class="story-eyebrow">{{ $spot->votes_count > 0 ? '#1 launch of the day' : 'Launching today' }}</p>
                            @endunless
                            @if ($spotRank && $spot->votes_count > 0)
                                <span class="text-xs font-semibold tabular-nums text-ink-2">#{{ $spotRank }} today</span>
                            @endif
                        </div>

                        <div class="spotlight-stage" aria-hidden="true">
                            <span class="spotlight-ring spotlight-ring-outer"></span>
                            <span class="spotlight-ring spotlight-ring-orbit"><span class="spotlight-orbiter"></span></span>
                            <span class="spotlight-ring spotlight-ring-inner"></span>
                            <span class="app-icon spotlight-logo size-24"><img src="{{ $spot->logoUrl() }}" alt="" width="96" height="96" @if ($i > 0) loading="lazy" @endif></span>
                        </div>

                        <div class="px-6 text-center sm:px-7">
                            <h2 class="text-[1.75rem] font-bold leading-tight tracking-[-0.03em]">{{ $spot->name }}</h2>
                            <p class="mx-auto mt-1.5 line-clamp-2 max-w-xs text-[0.9375rem] leading-snug text-ink-2">{{ $spot->tagline }}</p>
                            <p class="meta mt-3 flex justify-center">
                                <span>{{ $spot->category?->name ?? 'New launch' }}</span>
                                <span>{{ $spot->pricingLabel() }}</span>
                            </p>
                        </div>

                        <div class="story-footer relative z-20 mt-5">
                            <a href="{{ $spot->outboundUrl() }}" target="_blank" rel="{{ $spot->linkRel() }}{{ $isFeaturedSpot ? ' sponsored' : '' }}" data-track-click="{{ route('click', $spot) }}"
                               class="btn btn-primary btn-sm flex-1">
                                Visit {{ $spot->name }} <x-icon name="arrow-up-right" :size="14" :stroke="2" />
                            </a>
                            <x-vote-button :product="$spot" :voted-ids="$votedIds" />
                        </div>
                    </div>
                @endforeach

                @if ($spots->count() > 1)
                    <div class="relative z-20 flex items-center gap-3 px-6 pb-4 sm:px-7">
                        <span class="featured-progress !mt-0 flex-1" aria-hidden="true"><span data-progress></span></span>
                        <div class="flex items-center gap-2 text-ink-3">
                            <button type="button" data-prev class="grid size-6 place-items-center rounded-full hover:bg-fill hover:text-ink" aria-label="Previous featured app"><x-icon name="chevron-left" :size="14" :stroke="2.25" /></button>
                            <span class="flex items-center gap-1.5">
                                @foreach ($spots as $i => $spot)
                                    <button type="button" data-dot aria-label="Show {{ $spot->name }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}"
                                            class="h-1.5 w-1.5 rounded-full bg-ink-3/50 transition-all duration-300 aria-[current=true]:w-4 aria-[current=true]:bg-accent"></button>
                                @endforeach
                            </span>
                            <button type="button" data-next class="grid size-6 place-items-center rounded-full hover:bg-fill hover:text-ink" aria-label="Next featured app"><x-icon name="chevron-right" :size="14" :stroke="2.25" /></button>
                        </div>
                    </div>
                @endif
            </article>
        @else
            <a href="{{ route('submit') }}" class="story-card group flex min-h-[28rem] flex-col justify-between p-6 sm:p-7" data-reveal>
                <div>
                    <p class="story-eyebrow">#1 launch of the day</p>
                    <h2 class="mt-2 text-[1.75rem] font-bold leading-tight tracking-[-0.03em]">This spot is open.</h2>
                    <p class="mt-1.5 text-[0.9375rem] leading-snug text-ink-2">Launch today and the top app of the day takes this card.</p>
                </div>
                <span class="grid size-28 place-items-center self-center rounded-[1.6rem] border-2 border-dashed border-ink-3 text-ink-3 transition-transform duration-500 group-hover:scale-105"><x-icon name="plus" :size="32" :stroke="1.75" /></span>
                <span class="btn btn-primary w-full">Launch your product</span>
            </a>
        @endif

        @include('partials.home-blog')
    </section>

    {{-- Find an app: search and the busiest categories --}}
    <section class="mx-auto mt-5 flex max-w-[90rem] flex-col gap-3 px-4 sm:px-6 lg:flex-row lg:items-center" aria-label="Find an app">
        <form method="GET" action="{{ route('discover') }}" role="search" class="relative w-full shrink-0 lg:w-96">
            <label for="home-search" class="sr-only">Search apps</label>
            <x-icon name="search" :size="17" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-2" />
            <input id="home-search" name="q" type="search" required placeholder="Search {{ number_format($allAppsTotal) }} apps" class="input !h-12 !rounded-full !pr-24 !pl-11">
            <button class="btn btn-primary btn-sm absolute top-1/2 right-2 -translate-y-1/2 !rounded-full">Search</button>
        </form>
        @if ($categories->isNotEmpty())
            <nav class="-mx-4 flex min-w-0 gap-1.5 overflow-x-auto px-4 [scrollbar-width:none] lg:mx-0 lg:px-0" aria-label="Popular categories">
                @foreach ($categories->where('slug', '!=', 'other')->take(9) as $category)
                    <a href="{{ route('category', $category) }}" class="chip !h-10 shrink-0 !px-4 !text-sm">{{ $category->name }} <span class="tabular-nums text-ink-3">{{ $category->products_count }}</span></a>
                @endforeach
            </nav>
        @endif
    </section>

    {{-- Pro verified: every live Pro launch (a Pro perk), featured ones first --}}
    @if ($proShelf->isNotEmpty())
        <section class="mx-auto mt-12 max-w-[90rem]" aria-labelledby="pro-verified">
            <div class="px-4 sm:px-6"><div class="ios-section-header">
                <h2 id="pro-verified" class="ios-section-title inline-flex items-center gap-2">
                    Pro verified <x-pro-badge icon-only class="!size-5" />
                </h2>
                <a href="{{ route('discover', ['pro' => 1]) }}">See all {{ $proTotal }}</a>
            </div></div>
            <p class="-mt-2 mb-3 px-5 text-sm text-ink-2 sm:px-7">Makers who went Pro. Rankings stay by votes only.</p>
            <ul class="ios-shelf">
                @foreach ($proShelf as $product)
                    <li class="card relative flex w-[17rem] shrink-0 snap-start flex-col gap-3 p-4">
                        @if ($product->isFeatured())
                            <span class="absolute top-3 right-3 text-[0.625rem] font-bold uppercase tracking-[0.08em] text-[var(--accent)]">Featured</span>
                        @endif
                        <div class="flex items-center gap-3">
                            <span class="app-icon size-14"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="56" height="56"></span>
                            <span class="min-w-0">
                                <a href="{{ route('product', $product) }}" class="flex items-center gap-1.5 font-semibold tracking-[-0.015em] hover:underline hover:decoration-ink-3 hover:underline-offset-4">
                                    <span class="truncate">{{ $product->name }}</span><x-pro-badge />
                                </a>
                                <span class="block truncate text-xs text-ink-2">{{ $product->category?->name ?? 'App' }} · {{ number_format($product->votes_count) }} upvotes</span>
                            </span>
                        </div>
                        <p class="line-clamp-2 min-h-[2.5rem] text-sm leading-snug text-ink-2">{{ $product->tagline }}</p>
                        <div class="mt-auto flex items-center justify-between gap-2">
                            @if ($product->user)
                                <a href="{{ $product->user->profileUrl() }}" class="flex min-w-0 items-center gap-1.5 text-xs text-ink-2 hover:text-ink">
                                    <x-avatar :user="$product->user" class="size-5 text-[0.5rem]" />
                                    <span class="truncate">{{ $product->user->name }}</span>
                                    <x-pro-badge icon-only class="!size-3" />
                                </a>
                            @endif
                            <a href="{{ $product->outboundUrl() }}" target="_blank" rel="{{ $product->linkRel() }}" data-track-click="{{ route('click', $product) }}" class="btn btn-outline btn-sm shrink-0 !rounded-full">
                                Visit <x-icon name="arrow-up-right" :size="13" :stroke="2" />
                            </a>
                        </div>
                    </li>
                @endforeach
                @if ($paymentsAvailable)
                    <li class="card flex w-[17rem] shrink-0 snap-start flex-col items-center justify-center gap-2 border border-dashed border-line p-4 text-center">
                        <x-pro-badge size="md" />
                        <p class="mt-1 font-semibold">Your app here</p>
                        <p class="text-xs leading-snug text-ink-2">Go Pro for this shelf, a dofollow backlink and a week on the homepage banner.</p>
                        <a href="{{ route('pricing') }}" class="btn btn-primary btn-sm mt-1">See Pro</a>
                    </li>
                @endif
            </ul>
        </section>
    @endif

    {{-- Top Charts + widgets --}}
    <section class="mx-auto mt-12 grid max-w-[90rem] grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-10">
        <div class="min-w-0" data-feed>
            <div data-segments>
                <div class="ios-section-header">
                    <h2 id="top-charts" class="ios-section-title">Top Charts</h2>
                    <a href="{{ route('rankings', 'week') }}">See all</a>
                </div>
                <div class="ios-segmented mb-4" role="tablist" aria-label="Chart period">
                    <button type="button" role="tab" data-seg="today" aria-selected="true">Today</button>
                    <button type="button" role="tab" data-seg="week" aria-selected="false">This week</button>
                    <button type="button" role="tab" data-seg="month" aria-selected="false">This month</button>
                </div>

                {{-- Today: the live board, with category filters --}}
                @php($boardCategories = $today->pluck('category')->filter()->unique('id')->sortBy('name')->values())
                <div data-seg-panel="today" data-board>
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-1 pb-3">
                        <p class="text-[0.9375rem] font-semibold">Launching today</p>
                        <span class="text-[0.8125rem] text-ink-2">Voting closes in <span class="font-semibold tabular-nums text-ink" data-countdown="{{ today('UTC')->addDay()->toIso8601String() }}">--:--:--</span></span>
                    </div>

                    @if ($boardCategories->count() > 1)
                        <div class="flex gap-1.5 overflow-x-auto px-1 pb-3" data-board-filters aria-label="Filter by category">
                            <button type="button" data-filter="" aria-pressed="true" class="chip !h-8 shrink-0 !pl-3 !text-xs aria-pressed:!bg-ink aria-pressed:!text-on-ink">All <span class="tabular-nums opacity-60">{{ $today->count() }}</span></button>
                            @foreach ($boardCategories as $c)
                                <button type="button" data-filter="{{ $c->slug }}" aria-pressed="false" class="chip !h-8 shrink-0 !pl-3 !text-xs aria-pressed:!bg-ink aria-pressed:!text-on-ink">{{ $c->name }} <span class="tabular-nums opacity-60">{{ $today->where('category_id', $c->id)->count() }}</span></button>
                            @endforeach
                        </div>
                    @endif

                    <div class="card overflow-hidden" data-reveal>
                        @if ($today->isNotEmpty())
                            <ol>
                                @foreach ($today as $i => $product)
                                    <x-product-row :product="$product" :rank="$i + 1" :voted-ids="$votedIds" />
                                @endforeach
                            </ol>
                            <p data-board-empty hidden class="px-6 py-10 text-center text-sm text-ink-2">No launches in this category today.</p>
                        @else
                            <div class="flex flex-col items-center justify-between gap-3 px-5 py-5 text-center sm:flex-row sm:text-left">
                                <div>
                                    <p class="text-sm font-semibold">No launches today yet. New ones go live at <x-local-time :at="today('UTC')->addDay()" /></p>
                                    <p class="mt-0.5 text-xs text-ink-2">Meanwhile, browse this week’s chart or every app below.</p>
                                </div>
                                <a href="{{ route('submit') }}" class="btn btn-primary btn-sm shrink-0">Book a launch date</a>
                            </div>
                        @endif
                    </div>
                </div>

                @foreach (['week' => [$weekChart, 'No launches yet this week.', 'week'], 'month' => [$monthChart, 'No launches yet this month.', 'month']] as $seg => [$chart, $emptyText, $period])
                    <div data-seg-panel="{{ $seg }}" hidden>
                        <div class="card overflow-hidden">
                            @if ($chart->isNotEmpty())
                                <ol>
                                    @foreach ($chart as $i => $product)
                                        <x-product-row :product="$product" :rank="$i + 1" :voted-ids="$votedIds" />
                                    @endforeach
                                </ol>
                            @else
                                <p class="px-6 py-10 text-center text-sm text-ink-2">{{ $emptyText }}</p>
                            @endif
                        </div>
                        <a href="{{ route('rankings', $period) }}" class="mt-2 block w-full rounded-full py-2 text-center text-sm font-medium text-ink-2 hover:bg-fill hover:text-ink">Full {{ $seg === 'week' ? 'weekly' : 'monthly' }} rankings</a>
                    </div>
                @endforeach
            </div>

            @if ($yesterday->isNotEmpty())
                @include('partials.feed-day', ['day' => today()->subDay(), 'products' => $yesterday])
            @endif

            <div data-feed-more>
                @if ($nextDay)
                    <button type="button" class="btn btn-outline mt-8 w-full" data-feed-next="{{ route('home.day', $nextDay->toDateString()) }}">
                        Show earlier launches
                    </button>
                @endif
            </div>
        </div>

        <aside class="space-y-6" data-float-sidebar aria-label="More on RankedLaunch">
            {{-- Live rankings widget --}}
            @if ($today->isNotEmpty() || $week->isNotEmpty())
                <x-live-ranking :products="$today->take(5)" :week="$week" :week-label="$weekLabel" tab="week" :pulse="$pulse" :chrome="false" />
            @else
                <x-rank-demo />
            @endif

            <x-featured-spot :products="$featuredSpot" data-sidebar-featured />

            {{-- Last week's award winners --}}
            @if ($lastWeekWinners->isNotEmpty())
                <section>
                    <div class="ios-section-header">
                        <h2 class="text-[1.0625rem] font-bold tracking-[-0.02em]">Last week’s winners</h2>
                        <a href="{{ route('winners') }}">All winners</a>
                    </div>
                    <ol class="card overflow-hidden">
                        @foreach ($lastWeekWinners->take(3) as $product)
                            <li class="list-row" style="--inset: 3.75rem">
                                <a href="{{ route('product', $product) }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-surface-2">
                                    <span class="app-icon size-9"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="36" height="36"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium">{{ $product->name }}</span>
                                        <span class="block truncate text-xs text-ink-2">{{ number_format($product->votes_count) }} upvotes</span>
                                    </span>
                                    <x-award-chip :award="app(\App\Services\Awards::class)->describe('week', $product->award_rank)" />
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- Top makers this month --}}
            @if ($topMakers->isNotEmpty())
                <section>
                    <div class="ios-section-header">
                        <h2 class="text-[1.0625rem] font-bold tracking-[-0.02em]">Top makers</h2>
                        <a href="{{ route('leaderboard') }}">Leaderboard</a>
                    </div>
                    <ol class="card overflow-hidden">
                        @foreach ($topMakers as $maker)
                            <li class="list-row" style="--inset: 3.75rem">
                                <a href="{{ $maker->profileUrl() }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-surface-2">
                                    <x-avatar :user="$maker" class="size-9 text-xs" />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-1 truncate text-sm font-medium">{{ $maker->name }}@if ($maker->isProMaker())<x-pro-badge icon-only class="!size-3.5" />@endif</span>
                                        <span class="block truncate text-xs text-ink-2">{{ $maker->launches }} {{ Str::plural('launch', $maker->launches) }} · {{ number_format((int) $maker->earned) }} upvotes</span>
                                    </span>
                                    <x-icon name="chevron-right" :size="15" :stroke="2" class="shrink-0 text-ink-3" />
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- Categories: an iOS grouped list --}}
            @if ($categories->isNotEmpty())
                <section>
                    <div class="ios-section-header">
                        <h2 class="text-[1.0625rem] font-bold tracking-[-0.02em]">Categories</h2>
                        <a href="{{ route('discover') }}">See all</a>
                    </div>
                    <ul class="card overflow-hidden">
                        @foreach ($categories->take(8) as $category)
                            <li class="list-row" style="--inset: 1rem">
                                <a href="{{ route('category', $category) }}" class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-surface-2">
                                    <span class="min-w-0 flex-1 truncate font-medium">{{ $category->name }}</span>
                                    <span class="tabular-nums text-ink-2">{{ $category->products_count }}</span>
                                    <x-icon name="chevron-right" :size="15" :stroke="2" class="shrink-0 text-ink-3" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </section>

    {{-- Worth a look: the least-seen recent launches, so every app keeps getting traffic after launch day --}}
    @if ($worthALook->isNotEmpty())
        <section class="mx-auto mt-16 max-w-[90rem] px-4 sm:px-6" aria-labelledby="worth-a-look">
            <div class="ios-section-header">
                <h2 id="worth-a-look" class="ios-section-title">Worth a look</h2>
                <a href="{{ route('discover') }}">Discover more</a>
            </div>
            <p class="-mt-2 mb-4 px-1 text-sm text-ink-2">Recent launches that haven’t had many visitors yet. The list changes every 10 minutes.</p>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($worthALook as $product)
                    <x-app-card :product="$product" :voted-ids="$votedIds" class="{{ $loop->index >= 4 ? 'max-sm:hidden' : '' }}" />
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Coming up: a horizontal shelf --}}
    @if ($upcoming->isNotEmpty())
        <section class="mx-auto mt-16 max-w-[90rem]" aria-labelledby="coming-up">
            <div class="px-4 sm:px-6"><div class="ios-section-header">
                <h2 id="coming-up" class="ios-section-title">Coming up</h2>
                <a href="{{ route('upcoming') }}">{{ $upcomingTotal > 0 ? 'See all '.$upcomingTotal : 'See all' }}</a>
            </div></div>
            <ul class="ios-shelf">
                @foreach ($upcoming as $product)
                    <li class="card flex w-[17rem] shrink-0 snap-start flex-col gap-3 p-4">
                        <div class="flex items-center gap-3">
                            <span class="app-icon size-14"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="56" height="56"></span>
                            <span class="min-w-0">
                                <a href="{{ route('product', $product) }}" class="block truncate font-semibold tracking-[-0.015em] hover:underline hover:decoration-ink-3 hover:underline-offset-4">{{ $product->name }}</a>
                                <span class="block truncate text-xs text-ink-2">{{ $product->launch_date->isTomorrow() ? 'Tomorrow' : $product->launch_date->format('D, M j') }}@if ($product->category) · {{ $product->category->name }}@endif</span>
                            </span>
                        </div>
                        <p class="line-clamp-2 min-h-[2.5rem] text-sm leading-snug text-ink-2">{{ $product->tagline }}</p>
                        <x-toggle-button :url="route('remind', $product)" :active="isset($remindedIds[$product->id])" icon="bell" on="Reminder on" off="Notify me" :label="'Notify me when '.$product->name.' launches'" class="w-full justify-center" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @include('partials.all-apps')

    {{-- How an app gets traffic here. Only things the site really does. --}}
    <section class="mx-auto mt-20 max-w-[90rem] px-4 sm:px-6" aria-labelledby="get-traffic" data-reveal>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="story-eyebrow">For makers</p>
                <h2 id="get-traffic" class="mt-2 text-[2rem] font-bold leading-[1.08] tracking-[-0.04em] sm:text-[2.5rem]">How your app gets seen.</h2>
            </div>
            <a href="{{ route('submit') }}" class="btn btn-primary">Launch your product</a>
        </div>
        <ol class="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['flame', 'Launch day', 'You’re on today’s homepage board for 24 hours, and people who asked for a reminder hear from us.'],
                ['eye', 'After launch', 'Quiet launches come back in “Worth a look”, so your day isn’t your only chance.'],
                ['search', 'Search and categories', 'Your app keeps its own public page, listed in its category and in the sitemap search engines read.'],
                ['send', 'Your own audience', 'Your launch page has ready-to-post text for X and LinkedIn, plus a badge for your site that links back to your page.'],
            ] as [$icon, $title, $text])
                <li class="card p-5 sm:p-6">
                    <span class="grid size-10 place-items-center rounded-xl bg-fill"><x-icon :name="$icon" :size="19" /></span>
                    <h3 class="mt-5 font-semibold tracking-[-0.015em]">{{ $title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-2">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($paymentsAvailable)
        <x-pro-preview :pricing="$pricing" class="mt-20" />
    @endif

    @include('partials.home-live')

    @if ($featured->isNotEmpty())
        <section class="mx-auto mt-20 max-w-5xl px-4 sm:px-6">
            <div class="ios-section-header">
                <h2 class="ios-section-title">Featured launches</h2>
            </div>
            <p class="mb-4 px-1 text-sm text-ink-2">
                Pro launches, shown in rotation{{ $featuredTotal > $featured->count() ? ' ('.$featured->count().' of '.$featuredTotal.' right now)' : '' }}. Rankings are by votes only.
            </p>
            <ul class="card overflow-hidden" data-reveal>
                @foreach ($featured as $product)
                    <x-product-row :product="$product" :voted-ids="$votedIds" pinned />
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mx-auto mt-20 max-w-3xl px-4 sm:px-6">
        <x-newsletter source="home" />
    </div>

    {{-- Maker CTA: a dark story card --}}
    <section class="mx-auto mt-16 max-w-[90rem] px-4 sm:px-6" data-reveal>
        <div class="story-card story-card-dark px-6 py-14 text-center sm:px-10 sm:py-16">
            <p class="story-eyebrow">For makers</p>
            <h2 class="section-title mt-3">Built something?<br><span class="opacity-50">Put it on the board.</span></h2>
            <p class="mx-auto mt-4 max-w-md opacity-70">List it today or pick your launch day, free.@if ($paymentsAvailable) A {{ config('rankedlaunch.plans.pro.name') }} adds a dofollow backlink for {{ \App\Services\Pricing::dollars($pricing->priceFor('pro')) }}, one-time.@else Votes, stats and badges included while we’re in early access.@endif</p>
            <div class="mt-8 flex flex-wrap justify-center gap-2.5">
                <a href="{{ route('submit') }}" class="btn btn-lg bg-white text-black hover:opacity-90">Launch your product</a>
                <a href="{{ route('launch') }}" class="btn btn-lg bg-white/15 text-white hover:bg-white/25">Why launch here</a>
            </div>
        </div>
    </section>
</x-layout>
