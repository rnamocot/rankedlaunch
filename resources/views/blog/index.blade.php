<x-layout title="Blog: launch and growth guides for makers" description="Practical guides for indie makers and startups: where to launch, launch day checklists, getting your first users, earning backlinks and marketing with no budget.">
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

    <section class="intro mx-auto max-w-3xl px-4 pt-14 pb-10 text-center sm:px-6">
        <p class="text-sm font-medium text-ink-2">Blog &amp; guides</p>
        <h1 class="large-title mt-2">Launch smarter, grow faster</h1>
        <p class="mx-auto mt-4 max-w-xl text-[1.0625rem] text-ink-2">Practical guides for indie makers: where to launch, what to do on launch day, and how to turn one good day into steady growth.</p>
    </section>

    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        @php($lead = $posts->first())
        <a href="{{ $lead['url'] }}" class="tray card-hover group block" data-reveal>
            <article class="card grid overflow-hidden md:grid-cols-[1.25fr_1fr]">
                <img src="{{ $lead['image'] }}" alt="{{ $lead['image_alt'] }}" width="1600" height="900" class="aspect-[16/9] size-full object-cover md:aspect-auto" fetchpriority="high">
                <div class="flex flex-col justify-center p-6 sm:p-8">
                    <p class="meta"><span>{{ $lead['published']->format('M j, Y') }}</span><span>Guide</span></p>
                    <h2 class="mt-3 text-2xl font-bold leading-tight tracking-[-0.03em] sm:text-[1.75rem]">{{ $lead['title'] }}</h2>
                    <p class="mt-3 text-[0.9875rem] leading-relaxed text-ink-2">{{ $lead['excerpt'] }}</p>
                    <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold">Read the guide <x-icon name="arrow-right" :size="15" :stroke="2" class="transition-transform group-hover:translate-x-0.5" /></span>
                </div>
            </article>
        </a>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts->skip(1) as $post)
                <a href="{{ $post['url'] }}" class="tray card-hover group block" data-reveal>
                    <article class="card h-full overflow-hidden">
                        <img src="{{ $post['image'] }}" alt="{{ $post['image_alt'] }}" width="1600" height="900" loading="lazy" class="aspect-[16/9] w-full object-cover">
                        <div class="p-6">
                            <p class="meta"><span>{{ $post['published']->format('M j, Y') }}</span><span>Guide</span></p>
                            <h2 class="mt-2 text-lg font-bold leading-snug tracking-[-0.02em]">{{ $post['title'] }}</h2>
                            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-2">{{ $post['excerpt'] }}</p>
                        </div>
                    </article>
                </a>
            @endforeach
        </div>

        <div class="card mt-10 p-6 text-center" data-reveal>
            <p class="font-semibold">Ready to put this into practice?</p>
            <p class="mt-1 text-sm text-ink-2">List your product today or pick a launch day. It takes two minutes.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                <a href="{{ route('submit') }}" class="btn btn-primary">Launch your product</a>
                <a href="{{ route('how-it-works') }}" class="btn btn-outline">How launches work</a>
            </div>
        </div>
    </div>
</x-layout>
