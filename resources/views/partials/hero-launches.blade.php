{{-- Hero: today's top launches with upvote buttons, or the week's best on a quiet day --}}
@php
    $heroApps = ($today->isNotEmpty() ? $today : $week)->take(5);
    $heroTitle = $today->isNotEmpty() ? 'Launching today' : ($weekLabel === 'This week' ? 'Top this week' : 'Recent launches');
@endphp
<div class="hero-launches flex flex-col rounded-[1.25rem] bg-surface-2 p-1.5">
    <div class="flex items-baseline justify-between gap-3 px-3 pt-2 pb-2.5">
        <h2 class="text-sm font-semibold">{{ $heroTitle }}</h2>
        <time datetime="{{ today()->toDateString() }}" class="text-xs text-ink-2">{{ today()->format('l, F j') }}</time>
    </div>
    <ul class="flex-1 overflow-hidden rounded-2xl bg-surface">
        @forelse ($heroApps as $app)
            <li class="list-row relative flex items-center gap-3 px-3 py-2 hover:bg-surface-2" style="--inset: 4rem">
                <span class="app-icon size-10 shrink-0"><img src="{{ $app->logoUrl() }}" alt="" width="40" height="40"></span>
                <span class="min-w-0 flex-1">
                    <a href="{{ route('product', $app) }}" class="block truncate text-sm font-semibold after:absolute after:inset-0">{{ $app->name }}</a>
                    <span class="block truncate text-xs text-ink-2">{{ $app->tagline }}</span>
                </span>
                <span class="relative z-10"><x-vote-button :product="$app" :voted-ids="$votedIds" /></span>
            </li>
        @empty
            <li class="px-5 py-12 text-center text-sm text-ink-2">No launches yet. <a href="{{ route('submit') }}" class="font-semibold text-ink">Be the first</a></li>
        @endforelse
    </ul>
    <a href="{{ $today->isNotEmpty() ? '#top-charts' : route('rankings', 'week') }}" class="flex items-center justify-center gap-1 px-3 pt-2.5 pb-1.5 text-xs font-semibold text-ink-2 hover:text-ink">
        {{ $today->count() > 5 ? 'See all '.$today->count().' launches' : 'See the charts' }} <x-icon name="arrow-right" :size="12" :stroke="2.25" />
    </a>
</div>
