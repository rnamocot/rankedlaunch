<x-layout title="Winners" description="Award winners on RankedLaunch: the top 5 products of the day, week, month and year, ranked by community upvotes.">
    <section class="intro mx-auto max-w-[90rem] px-4 pt-12 pb-6 sm:px-6">
        <p class="story-eyebrow">Awards</p>
        <h1 class="mt-1.5 text-[2rem] font-bold leading-tight tracking-[-0.03em] sm:text-[2.5rem]">Winners</h1>
        <p class="mt-1.5 max-w-xl text-ink-2">The top {{ \App\Services\Awards::TOP }} launches of each finished day, week, month and year win an award and a badge for their site. Ranked by votes only.</p>
    </section>

    @forelse ($sections as $section)
        <section class="mx-auto mt-8 max-w-[90rem] px-4 sm:px-6" aria-labelledby="winners-{{ $section['key'] }}" data-reveal>
            <div class="mb-4 flex items-baseline justify-between gap-3">
                <h2 id="winners-{{ $section['key'] }}" class="ios-section-title">{{ $section['label'] }}</h2>
                <span class="text-sm text-ink-2">{{ $section['range'] }}</span>
            </div>
            <ol class="grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 lg:grid-cols-5">
                @foreach ($section['winners'] as $product)
                    @php($award = $awards->describe($section['key'], $product->award_rank))
                    <li class="card card-hover relative flex flex-col items-center px-4 pt-16 pb-5 text-center {{ $award['rank'] === 1 ? 'featured-spot' : '' }}">
                        <x-award-ribbon :award="$award" class="absolute -top-1 left-4" />
                        <a href="{{ route('product', $product) }}" class="absolute inset-0 z-10" aria-label="{{ $product->name }}, {{ $award['label'] }}"></a>
                        <span class="app-icon {{ $award['rank'] === 1 ? 'size-20' : 'size-16' }}"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="80" height="80"></span>
                        <p class="mt-3 flex max-w-full items-center gap-1.5 font-semibold tracking-[-0.015em]">
                            <span class="truncate">{{ $product->name }}</span>@if ($product->isPro())<x-pro-badge />@endif
                        </p>
                        <p class="mt-1 line-clamp-2 text-sm leading-snug text-ink-2">{{ $product->tagline }}</p>
                        <p class="meta mt-3 flex justify-center">
                            <span class="font-semibold text-ink tabular-nums">{{ number_format($product->votes_count) }} upvotes</span>
                            @if ($product->category)<span>{{ $product->category->name }}</span>@endif
                        </p>
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <div class="mx-auto max-w-[90rem] px-4 sm:px-6">
            <div class="card px-6 py-14 text-center">
                <p class="font-semibold">No winners yet</p>
                <p class="mt-1 text-sm text-ink-2">Winners appear once the first launch day is over.</p>
            </div>
        </div>
    @endforelse

    <div class="mx-auto mt-10 max-w-[90rem] px-4 sm:px-6">
        <a href="{{ route('rankings') }}" class="text-sm font-semibold hover:underline">See the live rankings →</a>
    </div>
</x-layout>
