@props(['posts', 'layout' => 'list'])
{{--
    "From the blog": latest guides. layout="list" for a sidebar (thumbnail, title, date),
    layout="grid" for a full-width row of cards under a page's main content.
--}}
@if ($posts->isNotEmpty())
    <section {{ $attributes }}>
        <div class="ios-section-header">
            <h2 class="text-[1.0625rem] font-bold tracking-[-0.02em]">From the blog</h2>
            <a href="{{ route('blog.index') }}">All guides</a>
        </div>
        @if ($layout === 'grid')
            <ul class="grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 xl:grid-cols-4">
                @foreach ($posts as $post)
                    <li>
                        <a href="{{ $post['url'] }}" class="card card-hover group flex h-full flex-col overflow-hidden">
                            <span class="block aspect-[16/9] overflow-hidden bg-fill">
                                <img src="{{ $post['image'] }}" alt="" width="400" height="225" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                            </span>
                            <span class="flex flex-1 flex-col p-4">
                                <span class="line-clamp-2 text-sm font-semibold leading-snug tracking-[-0.01em]">{{ $post['title'] }}</span>
                                <span class="mt-auto pt-2 text-xs text-ink-2">{{ $post['published']->format('M j, Y') }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="card overflow-hidden">
                @foreach ($posts as $post)
                    <li class="list-row" style="--inset: 5.5rem">
                        <a href="{{ $post['url'] }}" class="group flex items-center gap-3 px-3 py-3">
                            <span class="block size-16 shrink-0 overflow-hidden rounded-xl bg-fill">
                                <img src="{{ $post['image'] }}" alt="" width="64" height="64" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                            </span>
                            <span class="min-w-0">
                                <span class="line-clamp-2 text-sm font-semibold leading-snug tracking-[-0.01em] group-hover:underline group-hover:decoration-ink-3 group-hover:underline-offset-4">{{ $post['title'] }}</span>
                                <span class="mt-1 block text-xs text-ink-2">{{ $post['published']->format('M j, Y') }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
