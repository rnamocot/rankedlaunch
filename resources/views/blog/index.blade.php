<x-layout :title="$topic ? $topic.' guides for makers' : 'Blog: launch and growth guides for makers'" description="Practical guides for indie makers and startups: where to launch, launch day checklists, getting your first users, earning backlinks and marketing with no budget.">
    <x-slot:head>
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            'name' => 'RankedLaunch Blog',
            'url' => route('blog.index'),
            'description' => 'Launch and growth guides for indie makers and startups.',
            'publisher' => ['@type' => 'Organization', 'name' => 'RankedLaunch', 'url' => route('home')],
            'blogPost' => $posts->map(fn ($post) => [
                '@type' => 'BlogPosting',
                'headline' => $post['title'],
                'url' => $post['url'],
                'image' => $post['image'],
                'datePublished' => $post['published']->toAtomString(),
            ])->all(),
        ]" />
    </x-slot:head>

    @php
        $lead = $posts->first();
        $picks = $posts->slice(1, 4)->values();
        $grid = $filtered ?? $posts->slice(5)->values();
    @endphp

    <section class="mx-auto max-w-6xl px-4 pt-12 pb-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="story-eyebrow">Blog &amp; guides</p>
                <h1 class="large-title mt-2">Launch smarter, grow faster</h1>
                <p class="mt-3 max-w-xl text-[1.0625rem] text-ink-2">Practical guides for indie makers: where to launch, what to do on launch day, and how to turn one good day into steady growth.</p>
            </div>
            <p class="text-sm text-ink-2">{{ $posts->count() }} guides</p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        @unless ($topic)
            {{-- Lead story and editor's picks --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]" data-reveal>
                <a href="{{ $lead['url'] }}" class="blog-lead group">
                    <img src="{{ $lead['image'] }}" alt="{{ $lead['image_alt'] }}" width="1600" height="900" fetchpriority="high">
                    <span class="blog-lead-body">
                        <span class="blog-topic is-light">{{ $lead['topic'] }}</span>
                        <span class="mt-3 block text-2xl font-bold leading-tight tracking-[-0.03em] sm:text-[2rem]">{{ $lead['title'] }}</span>
                        <span class="mt-3 line-clamp-2 block max-w-xl text-[0.9375rem] leading-relaxed text-white/80">{{ $lead['excerpt'] }}</span>
                        <span class="mt-4 flex items-center gap-3 text-xs font-medium text-white/75">
                            <span>{{ $lead['published']->format('M j, Y') }}</span><span aria-hidden="true">·</span><span>{{ $lead['minutes'] }} min read</span>
                            <span class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-white">Read <x-icon name="arrow-right" :size="15" :stroke="2" class="transition-transform group-hover:translate-x-0.5" /></span>
                        </span>
                    </span>
                </a>

                <section aria-labelledby="picks">
                    <h2 id="picks" class="group-header"><span>Editor’s picks</span></h2>
                    <ol class="card overflow-hidden">
                        @foreach ($picks as $i => $post)
                            <li class="list-row" style="--inset: 1rem">
                                <a href="{{ $post['url'] }}" class="group flex items-center gap-3.5 px-4 py-3.5">
                                    <span class="w-5 shrink-0 text-lg font-bold tabular-nums text-ink-3">{{ $i + 1 }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">{{ $post['topic'] }}</span>
                                        <span class="mt-0.5 line-clamp-2 block text-sm font-semibold leading-snug tracking-[-0.01em] group-hover:underline group-hover:decoration-ink-3 group-hover:underline-offset-4">{{ $post['title'] }}</span>
                                        <span class="mt-1 block text-xs text-ink-2">{{ $post['minutes'] }} min read</span>
                                    </span>
                                    <span class="block size-16 shrink-0 overflow-hidden rounded-xl bg-fill">
                                        <img src="{{ $post['image'] }}" alt="" width="64" height="64" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        @endunless

        @if (! $topic && $recaps->isNotEmpty())
            <section id="weekly" class="mt-12 scroll-mt-24" data-reveal>
                <h2 class="group-header"><span>Weekly top launches</span></h2>
                <ul class="grid gap-4 md:grid-cols-3">
                    @foreach ($recaps as $recap)
                        <li><a href="{{ $recap['url'] }}" class="card card-hover flex h-full flex-col p-5">
                            <span class="font-bold leading-snug tracking-[-0.015em]">{{ $recap['title'] }}</span>
                            <span class="mt-2 text-sm text-ink-2">{{ $recap['summary'] }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($scheduled->isNotEmpty())
            <section class="mt-12">
                <h2 class="group-header"><span>Scheduled guides</span><span class="text-[0.8125rem] font-normal text-ink-2">Only you can see this</span></h2>
                <ul class="card overflow-hidden">
                    @foreach ($scheduled as $post)
                        <li class="list-row" style="--inset: 1rem"><a href="{{ $post['url'] }}" class="flex items-center gap-4 px-4 py-3 text-sm hover:bg-surface-2"><span class="min-w-0 flex-1 truncate font-medium">{{ $post['title'] }}</span><span class="shrink-0 text-ink-2">{{ $post['published']->format('D, M j') }}</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Topic filter and the grid --}}
        <nav class="-mx-4 mt-12 flex gap-1.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Topics" id="topics">
            <a href="{{ route('blog.index') }}#topics" @if(! $topic) aria-current="page" @endif class="discover-cat">All guides <span class="discover-count">{{ $posts->count() }}</span></a>
            @foreach ($topics as $name => $count)
                <a href="{{ route('blog.index', ['topic' => $name]) }}#topics" @if($topic === $name) aria-current="page" @endif class="discover-cat">{{ $name }} <span class="discover-count">{{ $count }}</span></a>
            @endforeach
        </nav>

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($grid as $post)
                <a href="{{ $post['url'] }}" class="card card-hover group flex flex-col overflow-hidden" data-reveal>
                    <span class="block aspect-[16/9] overflow-hidden bg-fill">
                        <img src="{{ $post['image'] }}" alt="{{ $post['image_alt'] }}" width="1600" height="900" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
                    </span>
                    <span class="flex flex-1 flex-col p-5">
                        <span class="blog-topic">{{ $post['topic'] }}</span>
                        <span class="mt-2.5 block text-lg font-bold leading-snug tracking-[-0.02em]">{{ $post['title'] }}</span>
                        <span class="mt-2 line-clamp-2 block text-sm leading-relaxed text-ink-2">{{ $post['excerpt'] }}</span>
                        <span class="meta mt-auto flex pt-4"><span>{{ $post['published']->format('M j, Y') }}</span><span>{{ $post['minutes'] }} min read</span></span>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-16 grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-newsletter source="blog" />
            <div class="card spotlight-featured relative isolate flex flex-col justify-center overflow-hidden p-6 sm:p-8" data-reveal>
                <span class="featured-glow" aria-hidden="true"><span></span></span>
                <p class="text-xl font-bold tracking-[-0.025em]">Ready to put this into practice?</p>
                <p class="mt-1.5 text-sm text-ink-2">List your product today or pick a launch day. It takes two minutes.</p>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    <a href="{{ route('submit') }}" class="btn btn-primary">Launch your product</a>
                    <a href="{{ route('how-it-works') }}" class="btn btn-outline">How launches work</a>
                </div>
            </div>
        </div>
    </div>
</x-layout>
