{{--
    Where visits come from (App\Services\SiteTraffic). Each source opens to show the pages that
    link here and the pages people land on. App page views by source go further back, so they sit beside it.
--}}
<div class="mt-8 grid grid-cols-1 items-start gap-8 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
    <section data-reveal>
        <h2 class="group-header"><span>Where visits come from</span><span class="text-xs font-normal text-ink-2">{{ number_format($traffic['total']) }} {{ Str::plural('visit', $traffic['total']) }} · {{ $periodLabel }}</span></h2>
        <div class="card overflow-hidden">
            @forelse ($traffic['sources'] as $source)
                <details class="list-row group">
                    <summary class="grid cursor-pointer list-none grid-cols-[minmax(0,1fr)_auto_1rem] items-center gap-x-4 gap-y-2 px-4 py-3 sm:grid-cols-[10rem_minmax(0,1fr)_auto_1rem]">
                        <span class="truncate text-sm font-semibold">{{ $source['label'] }}</span>
                        <span class="order-last col-span-full h-2 overflow-hidden rounded-full bg-fill sm:order-none sm:col-span-1">
                            <span data-grow class="block h-full rounded-full bg-ink" style="width: {{ max(2, $source['share']) }}%"></span>
                        </span>
                        <span class="text-right text-sm tabular-nums"><span class="font-semibold">{{ number_format($source['visits']) }}</span> <span class="text-xs text-ink-2">{{ $source['share'] }}%</span></span>
                        <x-icon name="chevron-right" :size="14" :stroke="2" class="text-ink-3 transition-transform group-open:rotate-90" />
                    </summary>
                    <div class="grid grid-cols-1 gap-5 px-4 pt-1 pb-4 text-sm sm:grid-cols-2">
                        @foreach (['Linked from' => $source['referrers'], 'Landed on' => $source['landings']] as $heading => $pages)
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-ink-2">{{ $heading }}</p>
                                <ul class="mt-1.5 space-y-1">
                                    @forelse ($pages as $page => $visits)
                                        <li class="flex justify-between gap-3">
                                            <span class="truncate" title="{{ $page }}">{{ $page }}</span>
                                            <span class="shrink-0 tabular-nums text-ink-2">{{ number_format($visits) }}</span>
                                        </li>
                                    @empty
                                        <li class="text-ink-2">No link shared by the browser.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="px-4 py-8 text-center text-sm text-ink-2">No visits recorded in this period.</p>
            @endforelse
        </div>
        <p class="mt-2 px-1 text-xs text-ink-2">“Direct” means the browser didn’t say: typed addresses, bookmarks and many apps. Your own visits aren’t counted. Add ?ref=name to links you post to see them by name.</p>
    </section>

    <section data-reveal>
        <h2 class="group-header"><span>App page views by source</span></h2>
        <ul class="card space-y-3 p-5">
            @php($max = max(1, ...array_values($appSources['totals']) ?: [0]))
            @forelse ($appSources['totals'] as $label => $count)
                <li class="grid grid-cols-[7rem_minmax(0,1fr)_3rem] items-center gap-3">
                    <span class="truncate text-sm font-medium" title="{{ $label }}">{{ $label }}</span>
                    <span class="h-2 overflow-hidden rounded-full bg-fill">
                        <span data-grow class="block h-full rounded-full bg-ink" style="width: {{ max(2, round($count / $max * 100)) }}%"></span>
                    </span>
                    <span class="text-right text-sm font-semibold tabular-nums">{{ number_format($count) }}</span>
                </li>
            @empty
                <li class="text-center text-sm text-ink-2">No app views in this period.</li>
            @endforelse
        </ul>
    </section>
</div>
