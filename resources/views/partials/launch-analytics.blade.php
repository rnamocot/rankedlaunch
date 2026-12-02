{{--
    Pro analytics for one launch (data from App\Services\LaunchAnalytics). Free launches get a
    blurred preview with an upgrade button instead; the preview shows placeholder shapes, never fake numbers.
--}}
@if ($analytics)
    <section>
        <h2 class="group-header">
            <span class="inline-flex items-center gap-2">Analytics <x-pro-badge /></span>
            <span class="text-xs font-normal text-ink-2">Last {{ $analytics['days'] }} days</span>
        </h2>

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($analytics['tiles'] as $tile)
                <div class="card p-4">
                    <dd class="flex items-baseline gap-2">
                        <span class="text-[1.625rem] font-bold tabular-nums tracking-[-0.03em]">{{ $tile['value'] }}</span>
                        @if ($tile['change'] !== null)
                            <span class="text-xs font-semibold tabular-nums {{ $tile['change'] >= 0 ? 'text-ink' : 'text-ink-2' }}" title="Last 7 days vs the 7 before">
                                {{ $tile['change'] >= 0 ? '↑' : '↓' }} {{ abs($tile['change']) }}%
                            </span>
                        @endif
                    </dd>
                    <dt class="mt-0.5 text-xs text-ink-2">{{ $tile['label'] }}</dt>
                </div>
            @endforeach
        </dl>

        <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-2">
            <x-admin.bar-chart title="Page views" :series="$analytics['series']['views']" />
            <x-admin.bar-chart title="Visits to your site" :series="$analytics['series']['clicks']" />
        </div>

        <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach ($analytics['breakdowns'] as $title => $rows)
                <div class="card p-5">
                    <p class="text-sm font-semibold">{{ $title }}</p>
                    @forelse ($rows as $row)
                        <div class="mt-3">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="truncate">{{ $title === 'Countries' ? (\Locale::getDisplayRegion('-'.$row['label'], 'en') ?: $row['label']) : $row['label'] }}</span>
                                <span class="shrink-0 tabular-nums text-ink-2">{{ number_format($row['views']) }} <span class="text-xs">· {{ $row['share'] }}%</span></span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-fill">
                                <div class="h-full rounded-full bg-ink {{ $loop->first ? '!bg-[var(--accent)]' : '' }}" style="width: {{ max(2, $row['share']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-ink-2">
                            {{ $title === 'Countries' ? 'Country data appears when your traffic comes through a CDN that reports it.' : 'Shows up after your first visitors.' }}
                        </p>
                    @endforelse
                </div>
            @endforeach
        </div>

        <p class="mt-3 px-1 text-sm text-ink-2">
            @if ($analytics['bestDay'])
                Best day: <span class="font-medium text-ink">{{ $analytics['bestDay']['date']->format('M j') }}</span> with {{ number_format($analytics['bestDay']['views']) }} page {{ Str::plural('view', $analytics['bestDay']['views']) }}.
            @endif
            Tip: share <span class="font-medium text-ink">{{ route('product', $product) }}?ref=newsletter</span> (or any word after ref=) to see that channel by name in Sources.
        </p>
    </section>
@elseif ($paymentsAvailable && $product->plan === 'free' && ! $product->isListing() && in_array($product->status, ['pending', 'approved']))
    <section>
        <h2 class="group-header">Analytics</h2>
        <div class="card relative overflow-hidden">
            {{-- Placeholder shapes only, blurred behind the call to action --}}
            <div class="pointer-events-none select-none p-5 blur-[6px]" aria-hidden="true">
                <div class="grid grid-cols-4 gap-3">
                    @foreach ([60, 45, 30, 50] as $w)
                        <div class="rounded-xl bg-fill p-4"><div class="h-6 rounded bg-fill-strong" style="width: {{ $w }}%"></div><div class="mt-2 h-2 w-2/3 rounded bg-fill-strong"></div></div>
                    @endforeach
                </div>
                <div class="mt-4 flex h-28 items-end gap-1">
                    @foreach ([20, 35, 30, 55, 40, 70, 95, 80, 60, 45, 50, 38, 42, 30, 28, 34, 26, 22, 30, 25] as $h)
                        <div class="flex-1 rounded-t bg-fill-strong" style="height: {{ $h }}%"></div>
                    @endforeach
                </div>
                <div class="mt-4 grid grid-cols-3 gap-3">
                    @foreach ([80, 55, 35] as $w)
                        <div class="rounded-xl bg-fill p-4"><div class="h-2 rounded bg-fill-strong" style="width: {{ $w }}%"></div><div class="mt-3 h-2 w-1/2 rounded bg-fill-strong"></div></div>
                    @endforeach
                </div>
            </div>
            <div class="absolute inset-0 grid place-items-center bg-[color-mix(in_srgb,var(--surface)_55%,transparent)] p-5 text-center">
                <div class="max-w-sm">
                    <x-pro-badge size="md" />
                    <p class="mt-3 font-semibold">See where your visitors come from</p>
                    <p class="mt-1 text-sm text-ink-2">Pro unlocks daily views and visits, click-through rate, traffic sources like Google, X and Reddit, devices and countries.</p>
                    <form method="POST" action="{{ route('launch.upgrade', $product) }}" class="mt-4">
                        @csrf
                        <button class="btn btn-primary">Unlock with Pro</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endif
