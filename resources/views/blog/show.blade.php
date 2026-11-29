<x-layout :title="$post['seo_title']" :description="$post['description']" :image="$post['image']" og-type="article">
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

    <article class="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
        <nav class="text-sm text-ink-2" aria-label="Breadcrumb">
            <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-1 hover:text-ink"><x-icon name="chevron-left" :size="15" :stroke="2" /> All guides</a>
        </nav>

        <header class="intro mt-6">
            <h1 class="large-title">{{ $post['title'] }}</h1>
            <p class="mt-4 text-[1.125rem] leading-relaxed text-ink-2">{{ $post['excerpt'] }}</p>
            <p class="meta mt-5"><span>By the RankedLaunch team</span><span><time datetime="{{ $post['published']->toDateString() }}">{{ $post['published']->format('F j, Y') }}</time></span><span>{{ $readingMinutes }} min read</span></p>
        </header>

        <figure class="tray mt-8">
            <img src="{{ $post['image'] }}" alt="{{ $post['image_alt'] }}" width="1600" height="900" class="card aspect-[16/9] w-full object-cover" fetchpriority="high">
        </figure>
        <p class="mt-2 text-right text-xs text-ink-3">Photo: <a href="https://unsplash.com/" rel="noopener" target="_blank" class="hover:text-ink-2">Unsplash</a></p>

        @if (count($toc) > 2)
            <nav class="card mt-8 p-5" aria-label="In this guide">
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

        <aside class="tray mt-14">
            <div class="card p-6 text-center sm:p-8">
                <p class="text-xl font-bold tracking-[-0.025em]">Launch your product on RankedLaunch</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-2">A daily ranked launch board for indie makers. Get early users, honest feedback, a permanent product page and a badge for your site.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                    <a href="{{ route('submit') }}" class="btn btn-primary">Launch your product</a>
                    <a href="{{ route('home') }}" class="btn btn-outline">See today’s launches</a>
                </div>
            </div>
        </aside>
    </article>

    @if ($related->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4 sm:px-6">
            <h2 class="text-xl font-bold tracking-[-0.025em]">Keep reading</h2>
            <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $next)
                    <a href="{{ $next['url'] }}" class="tray card-hover group block" data-reveal>
                        <article class="card h-full overflow-hidden">
                            <img src="{{ $next['image'] }}" alt="{{ $next['image_alt'] }}" width="1600" height="900" loading="lazy" class="aspect-[16/9] w-full object-cover">
                            <div class="p-5">
                                <h3 class="font-bold leading-snug tracking-[-0.015em]">{{ $next['title'] }}</h3>
                                <p class="mt-2 line-clamp-2 text-sm text-ink-2">{{ $next['excerpt'] }}</p>
                            </div>
                        </article>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
