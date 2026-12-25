@php($periodLabel = \App\Http\Controllers\Admin\AnalyticsController::PERIODS[$period])
<x-admin.shell title="Analytics" :subtitle="'Traffic, sign-ups and launches · '.$periodLabel">
    <x-slot:actions>
        <nav class="segmented max-w-full overflow-x-auto" aria-label="Period">
            @foreach (\App\Http\Controllers\Admin\AnalyticsController::PERIODS as $key => $label)
                <a href="{{ route('admin.analytics', ['period' => $key]) }}" @if($period === (string) $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </x-slot:actions>

    {{-- KPIs --}}
    <dl class="grid grid-cols-2 gap-3 md:grid-cols-4" data-reveal>
        @foreach ($kpis as $kpi)
            <div class="card p-4">
                <dt class="text-xs text-ink-2">{{ $kpi['label'] }}</dt>
                <dd class="mt-1 text-[1.5rem] font-bold tabular-nums tracking-[-0.03em]">{{ number_format($kpi['value']) }}</dd>
                <dd class="text-xs {{ ($kpi['change'] ?? 0) < 0 ? 'text-danger' : 'text-ink-2' }}">{{ $kpi['sub'] }}</dd>
            </div>
        @endforeach
    </dl>

    @include('admin.partials.traffic-sources')

    {{-- Charts --}}
    <div class="mt-8 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3" data-reveal>
        @foreach ($charts as $title => [$series, $format])
            <x-admin.bar-chart :title="$title" :series="$series" :format="$format" :period="$chartPeriod" />
        @endforeach
    </div>

    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        {{-- Top apps --}}
        <section data-reveal>
            <h2 class="group-header"><span>Most viewed apps</span><span class="text-xs font-normal text-ink-2">{{ $periodLabel }}</span></h2>
            <ol class="card overflow-hidden">
                @forelse ($topProducts as $i => $product)
                    <li class="list-row flex items-center gap-3 px-4 py-3" style="--inset: 4.5rem">
                        <span class="w-4 text-sm font-semibold tabular-nums">{{ $i + 1 }}</span>
                        <span class="app-icon size-9"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy"></span>
                        <span class="min-w-0 flex-1">
                            <a href="{{ route('admin.products.edit', $product) }}" class="block truncate text-sm font-semibold">{{ $product->name }}</a>
                            @if ($productSources = $appSources['products'][$product->id] ?? [])
                                <span class="block truncate text-xs text-ink-2">From {{ collect($productSources)->map(fn ($n, $source) => $source.' '.number_format($n))->implode(', ') }}</span>
                            @endif
                        </span>
                        <span class="meta flex shrink-0 tabular-nums">
                            <span>{{ number_format($product->period_views) }} views</span>
                            <span>{{ number_format($product->period_clicks) }} clicks</span>
                            <span>{{ $product->period_views ? round($product->period_clicks / $product->period_views * 100) : 0 }}% CTR</span>
                        </span>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-ink-2">No app views in this period.</li>
                @endforelse
            </ol>
        </section>

        <div class="space-y-8">
            @foreach ([
                'Apps by status' => [$statuses, fn ($key) => ucfirst(str_replace('_', ' ', $key))],
                'Submissions by plan' => [$plans, fn ($key) => config("rankedlaunch.plans.{$key}.name", ucfirst($key))],
                'Subscribers by source' => [$sources, fn ($key) => ucfirst($key)],
            ] as $heading => [$rows, $labelFor])
                @php($max = max(1, ...collect($rows)->values()->all() ?: [0]))
                <section data-reveal>
                    <h2 class="group-header"><span>{{ $heading }}</span></h2>
                    <ul class="card space-y-3 p-5">
                        @forelse ($rows as $key => $count)
                            <li class="grid grid-cols-[7rem_minmax(0,1fr)_3rem] items-center gap-3">
                                <span class="truncate text-sm font-medium">{{ $labelFor($key) }}</span>
                                <span class="h-2 overflow-hidden rounded-full bg-fill">
                                    <span data-grow class="block h-full rounded-full bg-ink" style="width: {{ max(2, round($count / $max * 100)) }}%"></span>
                                </span>
                                <span class="text-right text-sm font-semibold tabular-nums">{{ number_format($count) }}</span>
                            </li>
                        @empty
                            <li class="text-center text-sm text-ink-2">No data yet.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</x-admin.shell>
