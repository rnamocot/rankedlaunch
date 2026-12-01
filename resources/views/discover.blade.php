@php
    $activeCategory = $categories->firstWhere('slug', $filters['category'] ?? null);
    $heading = $activeCategory ? $activeCategory->name.' tools' : 'Discover tools';
    $groups = $categories->where('products_count', '>', 0)->groupBy(fn ($c) => $c->group ?: 'Categories');
    // Filter links keep the other filters and reset to page 1; the default sort stays out of the URL.
    $filterUrl = fn (array $change) => route('discover', array_filter(
        array_merge(\Illuminate\Support\Arr::only($filters, ['q', 'category', 'pricing', 'sort']), $change),
        fn ($value, $key) => filled($value) && ! ($key === 'sort' && $value === 'top'),
        ARRAY_FILTER_USE_BOTH,
    ));
@endphp
<x-layout :title="$filters['q'] ? 'Search: '.$filters['q'] : 'Discover the best new software tools'"
          description="Search and filter the best new SaaS, AI and developer tools from indie makers. Free, freemium and paid, ranked by real users."
          :noindex="filled($filters['q'])">
    <x-slot:head>
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $heading,
            'itemListElement' => $products->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $products->firstItem() + $i, 'url' => route('product', $p), 'name' => $p->name])->all(),
        ]" />
    </x-slot:head>

    <section class="intro mx-auto max-w-3xl px-4 pt-14 pb-10 text-center sm:px-6">
        <h1 class="large-title">Find the right tool.</h1>
        <p class="mx-auto mt-3 max-w-lg text-ink-2">New software from independent makers, ranked by the people who use it.</p>

        <form method="GET" action="{{ route('discover') }}" class="mx-auto mt-8 max-w-xl" role="search">
            @foreach (\Illuminate\Support\Arr::only($filters, ['category', 'pricing']) as $key => $value)
                @if (filled($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            @if ($filters['sort'] !== 'top')<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif
            <div class="relative">
                <x-icon name="search" :size="18" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-2" />
                <label for="q" class="sr-only">Search tools</label>
                <input id="q" name="q" value="{{ $filters['q'] }}" @if(! $filters['q'] && ! request()->hasAny(['category', 'pricing', 'page'])) autofocus @endif placeholder="Try “invoices”, “analytics” or “email”" class="input !h-12 !rounded-xl !pl-11 !pr-24 !text-base">
                <button class="btn btn-primary btn-sm absolute top-1/2 right-1.5 -translate-y-1/2">Search</button>
            </div>
        </form>
    </section>

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
        {{-- Category sidebar (desktop) / scrollable chips (mobile) --}}
        <aside class="lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:self-start lg:overflow-y-auto lg:pb-4" aria-label="Categories">
            <nav class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 lg:mx-0 lg:block lg:space-y-5 lg:overflow-visible lg:px-0">
                <div class="contents lg:block">
                    <a href="{{ $filterUrl(['category' => null]) }}" @if(! $activeCategory) aria-current="page" @endif class="discover-cat">
                        <span class="truncate">All tools</span><span class="discover-count">{{ number_format($totalLive) }}</span>
                    </a>
                </div>
                @foreach ($groups as $group => $items)
                    <div class="contents lg:block">
                        <p class="mb-1 hidden px-3 text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2 lg:block">{{ $group }}</p>
                        @foreach ($items as $category)
                            <a href="{{ $filterUrl(['category' => $category->slug]) }}" @if($activeCategory?->is($category)) aria-current="page" @endif class="discover-cat">
                                <span class="truncate">{{ $category->name }}</span><span class="discover-count">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0">
            {{-- Toolbar: heading and count, pricing and sort --}}
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-[1.375rem] font-bold tracking-[-0.025em]">{{ $activeCategory?->name ?? 'All tools' }}</h2>
                    <p class="mt-0.5 text-sm text-ink-2">
                        {{ number_format($products->total()) }} {{ Str::plural('tool', $products->total()) }}{{ $filters['q'] ? ' for “'.$filters['q'].'”' : '' }}
                        @if (array_filter(\Illuminate\Support\Arr::only($filters, ['q', 'category', 'pricing'])))
                            · <a href="{{ route('discover') }}" class="font-medium text-ink underline underline-offset-2">Clear filters</a>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <nav class="segmented" aria-label="Pricing">
                        <a href="{{ $filterUrl(['pricing' => null]) }}" @if(! ($filters['pricing'] ?? null)) aria-current="page" @endif>Any price</a>
                        @foreach (\App\Models\Product::PRICING_TYPES as $key => $label)
                            <a href="{{ $filterUrl(['pricing' => $key]) }}" @if(($filters['pricing'] ?? null) === $key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                    <form method="GET" action="{{ route('discover') }}">
                        @foreach (\Illuminate\Support\Arr::only($filters, ['q', 'category', 'pricing']) as $key => $value)
                            @if (filled($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                        @endforeach
                        <select name="sort" class="input !h-9 !w-auto !text-sm" aria-label="Sort" onchange="this.form.submit()">
                            @foreach ($sorts as $k => $l)<option value="{{ $k }}" @selected($filters['sort'] === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </form>
                </div>
            </div>

            @if ($products->isNotEmpty())
                <div class="tray grid grid-cols-1 gap-1.5 min-[480px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4" data-reveal>
                    @foreach ($products as $product)
                        <a href="{{ route('product', $product) }}" class="card card-hover group flex flex-col p-4">
                            <div class="flex items-start justify-between gap-3">
                                <span class="app-icon size-11"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy"></span>
                                <span class="flex items-center gap-0.5 rounded-full bg-fill px-2 py-0.5 text-xs font-semibold tabular-nums text-ink-2"><x-icon name="chevron-up" :size="13" :stroke="2.25" />{{ $product->votes_count }}</span>
                            </div>
                            <p class="mt-3.5 truncate font-semibold tracking-[-0.015em]">{{ $product->name }}</p>
                            <p class="mt-1 line-clamp-2 flex-1 text-sm leading-snug text-ink-2">{{ $product->tagline }}</p>
                            <p class="meta mt-3 flex min-w-0"><span class="truncate">{{ $product->category?->name }}</span><span class="shrink-0">{{ $product->isListing() ? 'Via '.$product->sourceLabel() : $product->pricingLabel() }}</span></p>
                        </a>
                    @endforeach
                </div>
                <div class="mt-6">{{ $products->links() }}</div>
            @else
                <div class="card px-6 py-14 text-center">
                    <p class="font-semibold">No tools match yet</p>
                    <p class="mt-1 text-sm text-ink-2">Try a broader search, or browse a category.</p>
                    <a href="{{ route('discover') }}" class="btn btn-secondary btn-sm mt-5">See all tools</a>
                </div>
            @endif

            <x-blog-sidebar :posts="$posts" layout="grid" class="mt-14" />
        </div>
    </div>

    <div class="mx-auto mt-16 max-w-5xl px-4 sm:px-6"><x-newsletter source="discover" /></div>
</x-layout>
