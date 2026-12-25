<x-layout :title="'Top products · '.$periods[$period]" :description="'The best new SaaS, AI and developer tools '.($period === 'all-time' ? 'of all time' : strtolower($periods[$period])).', ranked by upvotes from makers and early adopters on RankedLaunch.'">
    <x-slot:head>
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Top products · '.$periods[$period],
            'itemListElement' => $products->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $products->firstItem() + $i, 'url' => route('product', $p), 'name' => $p->name])->all(),
        ]" />
    </x-slot:head>

    @php
        // The podium only leads the first page; later pages are a plain ranked list.
        $podium = $products->onFirstPage() ? $products->getCollection()->take(3) : collect();
        $list = $products->getCollection()->slice($podium->count())->values();
        $listStart = $products->firstItem() + $podium->count();
    @endphp

    <section class="mx-auto max-w-[90rem] px-4 pt-12 pb-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="large-title">Rankings</h1>
                <p class="mt-3 text-ink-2">Ranked by upvotes from the community. Ties go to the earlier launch.</p>
            </div>
            <nav class="segmented max-w-full overflow-x-auto" aria-label="Period">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('rankings', $key) }}" @if($key === $period) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    <div class="mx-auto grid max-w-[90rem] grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            @if ($products->isNotEmpty())
                @if ($podium->isNotEmpty())
                    <ol class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-reveal>
                        @foreach ($podium as $i => $product)
                            <li>
                                <a href="{{ route('product', $product) }}" class="card card-hover relative flex h-full flex-col items-center overflow-hidden px-4 pt-7 pb-5 text-center {{ $i === 0 ? 'maker-podium-first' : '' }}">
                                    <span class="maker-medal {{ $i === 0 ? 'maker-medal-gold' : '' }}">{{ $i + 1 }}</span>
                                    <span class="app-icon size-16 shadow-[0_14px_30px_-12px_rgba(0,0,0,0.35)]"><img src="{{ $product->logoUrl() }}" alt="" width="64" height="64"></span>
                                    <span class="mt-3 block max-w-full truncate font-semibold tracking-[-0.015em]">{{ $product->name }}</span>
                                    <span class="mt-0.5 line-clamp-2 text-xs leading-snug text-ink-2">{{ $product->tagline }}</span>
                                    <span class="mt-auto pt-4 text-[1.5rem] font-bold leading-none tabular-nums tracking-[-0.03em]">{{ number_format($product->votes_count) }}</span>
                                    <span class="mt-1 text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">upvotes{{ $product->isFeatured() ? ' · Featured' : '' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if ($list->isNotEmpty())
                    <ol class="card overflow-hidden {{ $podium->isNotEmpty() ? 'mt-3' : '' }}" data-reveal>
                        @foreach ($list as $i => $product)
                            <x-product-row :product="$product" :rank="$listStart + $i" :voted-ids="$votedIds" />
                        @endforeach
                    </ol>
                @endif
                <div class="mt-6">{{ $products->links() }}</div>
            @else
                <div class="card px-6 py-14 text-center">
                    <p class="font-semibold">Nothing ranked yet</p>
                    <p class="mt-1 text-sm text-ink-2">Be the first launch of this {{ $period === 'today' ? 'day' : str_replace('all-time', 'board', $period) }}.</p>
                    <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-5">Submit your product</a>
                </div>
            @endif
        </div>

        <aside class="space-y-8" data-float-sidebar>
            <section data-reveal>
                <h2 class="group-header"><span>{{ $periods[$period] }}</span></h2>
                <dl class="card grid grid-cols-2 divide-x divide-line">
                    <div class="p-4">
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">Launches</dt>
                        <dd class="mt-1.5 text-[1.5rem] font-bold leading-none tabular-nums tracking-[-0.03em]">{{ number_format($summary['launches']) }}</dd>
                    </div>
                    <div class="p-4">
                        <dt class="text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">Upvotes</dt>
                        <dd class="mt-1.5 text-[1.5rem] font-bold leading-none tabular-nums tracking-[-0.03em]">{{ number_format($summary['upvotes']) }}</dd>
                    </div>
                </dl>
            </section>

            @if ($topCategories->isNotEmpty())
                <section data-reveal>
                    <h2 class="group-header"><span>Top categories</span></h2>
                    <ul class="card overflow-hidden">
                        @foreach ($topCategories as $category)
                            <li class="list-row" style="--inset: 1rem">
                                <a href="{{ route('category', $category) }}" class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-surface-2">
                                    <span class="min-w-0 flex-1 truncate font-medium">{{ $category->name }}</span>
                                    <span class="tabular-nums text-ink-2">{{ $category->period_count }}</span>
                                    <x-icon name="chevron-right" :size="15" :stroke="2" class="shrink-0 text-ink-3" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="card p-5" data-reveal>
                <p class="font-semibold">Want to be on this board?</p>
                <p class="mt-1 text-sm text-ink-2">Launch free or pick your day. Every upvote counts toward your rank.</p>
                <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-4 w-full">Launch your product</a>
            </div>

            <x-blog-sidebar :posts="$posts" />
        </aside>
    </div>
</x-layout>
