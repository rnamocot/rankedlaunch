{{-- "Pro picks" on blog posts: Pro launches get featured here (a Pro perk). $compact = sidebar version. --}}
@if ($proPicks->isNotEmpty())
    <div @class(['card relative p-5', 'mt-10 lg:hidden' => ! ($compact ?? false)])>
        <p class="flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-[0.06em] text-ink-2">
            <x-pro-badge icon-only class="!size-3.5" /> Pro picks
        </p>
        <ul class="mt-3 space-y-3">
            @foreach ($proPicks as $pick)
                <li>
                    <a href="{{ route('product', $pick) }}" class="group flex items-center gap-3">
                        <span class="app-icon size-10 shrink-0"><img src="{{ $pick->logoUrl() }}" alt="" loading="lazy" width="40" height="40"></span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold group-hover:underline group-hover:underline-offset-4">{{ $pick->name }}</span>
                            <span class="block truncate text-xs text-ink-2">{{ $pick->tagline }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($paymentsAvailable)
            <a href="{{ route('pricing') }}" class="mt-4 inline-flex text-xs font-semibold text-ink-2 hover:text-ink">Get your app here with Pro →</a>
        @endif
    </div>
@endif
