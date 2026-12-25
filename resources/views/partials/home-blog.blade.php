{{-- Bottom row of the hero: today's featured guide (a different one each day) and two more to read --}}
@if ($lead = $featuredPosts->first())
    <a href="{{ $lead['url'] }}" class="story-card group grid grid-cols-1 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:col-span-2" data-reveal>
        <span class="relative block aspect-[16/9] overflow-hidden bg-fill sm:aspect-auto sm:min-h-60">
            <img src="{{ $lead['image'] }}" alt="{{ $lead['image_alt'] }}" width="640" height="360" loading="lazy" class="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105">
        </span>
        <span class="flex flex-col justify-center p-6 sm:p-8">
            <span class="story-eyebrow">Featured guide · {{ $lead['topic'] }}</span>
            <span role="heading" aria-level="2" class="mt-2.5 line-clamp-3 text-[1.375rem] font-bold leading-tight tracking-[-0.03em] sm:text-[1.625rem]">{{ $lead['title'] }}</span>
            <span class="mt-2.5 line-clamp-2 text-[0.9375rem] leading-relaxed text-ink-2">{{ $lead['excerpt'] }}</span>
            <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold">Read the guide <x-icon name="arrow-right" :size="14" :stroke="2.25" /> <span class="ml-1 font-normal text-ink-2">{{ $lead['minutes'] }} min</span></span>
        </span>
    </a>
    <section class="story-card flex flex-col p-6 sm:p-7" aria-labelledby="home-blog" data-reveal>
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="home-blog" class="text-[1.0625rem] font-bold tracking-[-0.02em]">From the blog</h2>
            <a href="{{ route('blog.index') }}" class="text-sm text-ink-2 hover:text-ink">All guides</a>
        </div>
        <ul class="mt-3 flex flex-1 flex-col justify-around gap-3">
            @foreach ($featuredPosts->skip(1) as $post)
                <li>
                    <a href="{{ $post['url'] }}" class="group flex items-center gap-3.5">
                        <span class="block size-16 shrink-0 overflow-hidden rounded-xl bg-fill">
                            <img src="{{ $post['image'] }}" alt="" width="64" height="64" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </span>
                        <span class="min-w-0">
                            <span class="line-clamp-2 text-sm font-semibold leading-snug group-hover:underline group-hover:decoration-ink-3 group-hover:underline-offset-4">{{ $post['title'] }}</span>
                            <span class="mt-1 block text-xs text-ink-2">{{ $post['topic'] }} · {{ $post['minutes'] }} min</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
