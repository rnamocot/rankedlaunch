@php
    $top = $recap['launches'];
    $lead = $top->first();
    $image = route('og.week', $recap['monday']->toDateString());
    $published = $recap['monday']->copy()->addWeek();
    $description = $recap['total'].' new apps launched on RankedLaunch from '.$recap['range'].'. '.($recap['votes'] ? 'See the most upvoted, including ' : 'They include ').$top->take(3)->pluck('name')->join(', ', ' and ').'.';
@endphp
<x-layout :title="$recap['title']" :description="$description" :image="$image" og-type="article">
    <x-slot:head>
        <meta property="article:published_time" content="{{ $published->toAtomString() }}">
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BlogPosting',
                    'headline' => $recap['title'],
                    'description' => $description,
                    'image' => [$image],
                    'url' => $recap['url'],
                    'mainEntityOfPage' => $recap['url'],
                    'datePublished' => $published->toAtomString(),
                    'author' => ['@type' => 'Organization', 'name' => 'RankedLaunch', 'url' => route('about')],
                    'publisher' => ['@type' => 'Organization', 'name' => 'RankedLaunch', 'url' => route('home')],
                ],
                ['@type' => 'ItemList', 'itemListElement' => $top->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('product', $p), 'name' => $p->name])->all()],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'RankedLaunch', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $recap['title'], 'item' => $recap['url']],
                ]],
            ],
        ]" />
    </x-slot:head>

    <article class="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
        <nav class="text-sm text-ink-2" aria-label="Breadcrumb">
            <a href="{{ route('blog.index') }}#weekly" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="chevron-left" :size="15" :stroke="2" /> Blog</a>
        </nav>
        <header class="intro mt-6">
            <h1 class="large-title">{{ $recap['title'] }}</h1>
            <p class="mt-4 text-[1.125rem] leading-relaxed text-ink-2">
                {{ number_format($recap['total']) }} new apps launched on RankedLaunch that week{{ $recap['votes'] ? ' and collected '.number_format($recap['votes']).' '.Str::plural('upvote', $recap['votes']) : '' }}.@if ($lead->votes_count > $top[1]->votes_count) {{ $lead->name }} got the most, with {{ number_format($lead->votes_count) }}.@endif
                @if ($recap['topCategories']->isNotEmpty()) The busiest {{ $recap['topCategories']->count() === 1 ? 'category was' : 'categories were' }} {{ $recap['topCategories']->keys()->join(', ', ' and ') }}.@endif
            </p>
            <p class="mt-4 text-sm text-ink-2"><time datetime="{{ $published->toDateString() }}">{{ $published->format('F j, Y') }}</time></p>
        </header>

        <ol class="mt-10 space-y-4">
            @foreach ($top as $product)
                <li class="card p-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <a href="{{ route('product', $product) }}" class="app-icon size-14 shrink-0"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="56" height="56"></a>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-lg font-bold leading-snug tracking-[-0.02em]"><a href="{{ route('product', $product) }}" class="hover:underline hover:underline-offset-4">@if ($product->votes_count){{ $loop->iteration }}. @endif{{ $product->name }}</a></h2>
                            <p class="font-medium">{{ $product->tagline }}</p>
                            <p class="mt-2 text-[0.9375rem] leading-relaxed text-ink-2">{{ Str::limit(Str::squish(strip_tags($product->description)), 240) }}</p>
                            <p class="mt-3 text-sm text-ink-2">{{ $product->category?->name ?? 'App' }} · By <a href="{{ $product->user->profileUrl() }}" class="font-medium text-ink hover:underline hover:underline-offset-4">{{ $product->user->name }}</a></p>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <a href="{{ $product->outboundUrl() }}" target="_blank" rel="{{ $product->linkRel() }}" data-track-click="{{ route('click', $product) }}" class="btn btn-secondary btn-sm">Visit website <x-icon name="arrow-up-right" :size="13" :stroke="2" /></a>
                        <x-vote-button :product="$product" :voted-ids="$votedIds" />
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($recap['more']->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-xl font-bold tracking-[-0.025em]">Also launched that week</h2>
                <ul class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    @foreach ($recap['more'] as $product)
                        <li class="min-w-0 text-sm"><a href="{{ route('product', $product) }}" class="font-semibold hover:underline hover:underline-offset-4">{{ $product->name }}</a><span class="block truncate text-ink-2">{{ $product->tagline }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="card mt-12 p-6 sm:flex sm:items-center sm:gap-6">
            <div class="flex-1">
                <p class="font-semibold">Did your app launch that week?</p>
                <p class="mt-1 text-sm text-ink-2">Share this page with your users, or launch your next one free.</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <a href="https://x.com/intent/post?text={{ rawurlencode($recap['title']) }}&url={{ rawurlencode($recap['url']) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Post on X</a>
                <button type="button" class="btn btn-outline btn-sm" data-copy-link="{{ $recap['url'] }}">Copy link</button>
                <a href="{{ route('submit') }}" class="btn btn-primary btn-sm">Launch your app</a>
            </div>
        </div>
        <x-newsletter source="weekly" class="mt-6" />
    </article>
</x-layout>
