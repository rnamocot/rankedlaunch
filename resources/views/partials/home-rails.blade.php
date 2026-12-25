{{--
    Floating side panels in the empty margins of wide screens (1840px and up; smaller screens keep the normal sidebar).
    Left: jump to a section. Right: the Featured card, shown only while the sidebar's own copy is off screen.
--}}
@php
    $jumps = array_filter([
        'top-charts' => 'Top Charts',
        'worth-a-look' => $worthALook->isNotEmpty() ? 'Worth a look' : null,
        'coming-up' => $upcoming->isNotEmpty() ? 'Coming up' : null,
        'all-apps' => $allApps->isNotEmpty() ? 'All apps' : null,
        'get-traffic' => 'Get seen',
        'pro-preview' => $paymentsAvailable ? 'Pro analytics' : null,
    ]);
@endphp
<div class="float-rail float-rail-left" data-float-rail inert>
    <nav class="card p-2" aria-label="On this page">
        <p class="px-3 pt-2 pb-1 text-xs font-semibold text-ink-2">On this page</p>
        @foreach ($jumps as $id => $label)
            <a href="#{{ $id }}" data-jump="{{ $id }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-2 transition-colors hover:bg-fill hover:text-ink aria-[current]:bg-fill aria-[current]:text-ink">{{ $label }}</a>
        @endforeach
        <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-2 w-full">Launch free</a>
    </nav>
</div>
<div class="float-rail float-rail-right" data-float-rail="featured" inert>
    <x-featured-spot :products="$featuredSpot" />
</div>
