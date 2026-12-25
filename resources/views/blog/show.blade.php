<x-layout :title="$post['seo_title']" :description="$post['description']" :image="$post['image']" og-type="article" :noindex="$post['published']->isFuture()">
    <x-slot:head>
        <meta property="article:published_time" content="{{ $post['published']->toAtomString() }}">
        <meta property="article:modified_time" content="{{ $post['updated']->toAtomString() }}">
        <x-jsonld :data="[
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BlogPosting',
                    'headline' => $post['title'],
                    'description' => $post['description'],
                    'image' => [$post['image']],
                    'url' => $post['url'],
                    'mainEntityOfPage' => $post['url'],
                    'datePublished' => $post['published']->toAtomString(),
                    'dateModified' => $post['updated']->toAtomString(),
                    'wordCount' => str_word_count(strip_tags($body)),
                    'author' => ['@type' => 'Organization', 'name' => 'RankedLaunch', 'url' => route('about')],
                    'publisher' => ['@type' => 'Organization', 'name' => 'RankedLaunch', 'url' => route('home'), 'logo' => ['@type' => 'ImageObject', 'url' => url('/apple-touch-icon.png')]],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'RankedLaunch', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog.index')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $post['title'], 'item' => $post['url']],
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn ($qa) => [
                        '@type' => 'Question',
                        'name' => $qa[0],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
                    ], $post['faq']),
                ],
            ],
        ]" />
    </x-slot:head>

    <div class="blog-progress" aria-hidden="true"><span data-reading-progress></span></div>

    <div class="mx-auto grid max-w-6xl grid-cols-1 gap-12 px-4 pt-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_15rem]">
    <article class="min-w-0 max-w-3xl" data-article>
        <nav class="text-sm text-ink-2" aria-label="Breadcrumb">
            <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="chevron-left" :size="15" :stroke="2" /> All guides</a>
        </nav>

        @if ($post['published']->isFuture())
            <p class="mt-6 rounded-2xl bg-fill px-4 py-3 text-sm"><strong>Only you can see this.</strong> It goes live by itself on {{ $post['published']->format('l, F j, Y') }}.</p>
        @endif
        <header class="intro mt-6">
            <a href="{{ route('blog.index', ['topic' => $post['topic']]) }}#topics" class="blog-topic">{{ $post['topic'] }}</a>
            <h1 class="large-title mt-3">{{ $post['title'] }}</h1>
            <p class="mt-4 text-[1.125rem] leading-relaxed text-ink-2">{{ $post['excerpt'] }}</p>
            <div class="mt-6 flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-full bg-ink text-on-ink"><x-logo :size="20" :wordmark="false" /></span>
                <span class="text-sm">
                    <span class="block font-semibold">The RankedLaunch team</span>
                    <span class="meta flex"><span><time datetime="{{ $post['published']->toDateString() }}">{{ $post['published']->format('F j, Y') }}</time></span><span>{{ $readingMinutes }} min read</span></span>
                </span>
            </div>
        </header>

        <figure class="mt-8">
            <img src="{{ $post['image'] }}" alt="{{ $post['image_alt'] }}" width="1600" height="900" class="card aspect-[16/9] w-full object-cover" fetchpriority="high">
            @unless ($post['illustration'] ?? false)<figcaption class="mt-2 text-right text-xs text-ink-3">Photo: <a href="https://unsplash.com/" rel="noopener" target="_blank" class="hover:text-ink-2">Unsplash</a></figcaption>@endunless
        </figure>

        @if (count($toc) > 2)
            <nav class="card mt-8 p-5 lg:hidden" aria-label="In this guide">
                <p class="text-sm font-semibold">In this guide</p>
                <ol class="mt-3 grid gap-x-6 gap-y-1.5 text-sm text-ink-2 sm:grid-cols-2">
                    @foreach ($toc as $i => $item)
                        <li class="flex gap-2"><span class="tabular-nums text-ink-3">{{ $i + 1 }}.</span><a href="#{{ $item['id'] }}" class="hover:text-ink">{{ $item['title'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="prose-blog mt-10">
            {!! $body !!}

            <h2 id="faq">Frequently asked questions</h2>
            @foreach ($post['faq'] as [$question, $answer])
                <h3>{{ $question }}</h3>
                <p>{{ $answer }}</p>
            @endforeach
        </div>

        @include('partials.pro-picks')

        <aside class="mt-14">
            <div class="card spotlight-featured relative isolate overflow-hidden p-6 text-center sm:p-8">
                <span class="featured-glow" aria-hidden="true"><span></span></span>
                <p class="text-xl font-bold tracking-[-0.025em]">Launch your product on RankedLaunch</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-2">A daily ranked launch board for indie makers. Get early users, honest feedback, a permanent product page and a badge for your site.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <a href="{{ route('submit') }}" class="btn btn-primary">Launch your product</a>
                    <a href="{{ route('home') }}" class="btn btn-outline">See today’s launches</a>
                </div>
            </div>
        </aside>
    </article>

    {{-- Desktop: sticky contents with the current section highlighted, and share links --}}
    <aside class="hidden lg:block">
        <div class="sticky top-24 space-y-6">
            @if (count($toc) > 2)
                <nav aria-label="In this guide" data-toc>
                    <p class="mb-2 text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">In this guide</p>
                    <ol class="blog-toc">
                        @foreach ([...$toc, ['id' => 'faq', 'title' => 'FAQ']] as $item)
                            <li><a href="#{{ $item['id'] }}" data-toc-link="{{ $item['id'] }}">{{ $item['title'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            <div>
                <p class="mb-2 text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">Share</p>
                <div class="flex gap-2">
                    <a href="https://twitter.com/intent/tweet?text={{ rawurlencode($post['title']) }}&url={{ rawurlencode($post['url']) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">X</a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($post['url']) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">LinkedIn</a>
                    <button type="button" class="btn btn-outline btn-sm" data-copy-link="{{ $post['url'] }}">Copy link</button>
                </div>
            </div>

            @include('partials.pro-picks', ['compact' => true])
        </div>
    </aside>
    </div>

    @if ($related->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4 sm:px-6">
            <h2 class="text-xl font-bold tracking-[-0.025em]">Keep reading</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $next)
                    <a href="{{ $next['url'] }}" class="card card-hover group block overflow-hidden" data-reveal>
                        <article class="h-full">
                            <span class="block aspect-[16/9] overflow-hidden bg-fill"><img src="{{ $next['image'] }}" alt="{{ $next['image_alt'] }}" width="1600" height="900" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]"></span>
                            <div class="p-5">
                                <span class="blog-topic">{{ $next['topic'] }}</span>
                                <h3 class="mt-2.5 font-bold leading-snug tracking-[-0.015em]">{{ $next['title'] }}</h3>
                                <p class="mt-2 line-clamp-2 text-sm text-ink-2">{{ $next['excerpt'] }}</p>
                            </div>
                        </article>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
