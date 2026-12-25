@props(['product', 'votedIds' => []])
{{-- Compact card for homepage grids: opens the app page, with direct Visit and upvote buttons. --}}
<li {{ $attributes->merge(['class' => 'card group relative flex flex-col p-4']) }}>
    <div class="flex items-start gap-3">
        <span class="app-icon size-12 shrink-0"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="48" height="48"></span>
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-1.5">
                <a href="{{ route('product', $product) }}" class="truncate font-semibold tracking-[-0.015em] after:absolute after:inset-0 group-hover:underline group-hover:decoration-ink-3 group-hover:underline-offset-4">{{ $product->name }}</a>
                @if ($product->isPro())<x-pro-badge icon-only class="!size-3.5 shrink-0" />@endif
            </p>
            <p class="truncate text-xs text-ink-2">{{ $product->category?->name ?? 'App' }}@if ($product->isListing()) · Via {{ $product->sourceLabel() }}@endif</p>
        </div>
    </div>
    <p class="mt-3 line-clamp-2 min-h-[2.5rem] text-sm leading-snug text-ink-2">{{ $product->tagline }}</p>
    <div class="relative z-10 mt-4 flex items-center gap-2">
        <a href="{{ $product->outboundUrl() }}" target="_blank" rel="{{ $product->linkRel() }}" data-track-click="{{ route('click', $product) }}" class="btn btn-secondary btn-sm flex-1" aria-label="Visit {{ $product->name }}">
            Visit <x-icon name="arrow-up-right" :size="13" :stroke="2" />
        </a>
        <x-vote-button :product="$product" :voted-ids="$votedIds" />
    </div>
</li>
