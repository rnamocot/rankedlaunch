@props(['pricing'])
{{-- What Pro analytics looks like. Made-up numbers, always labelled as an example; same panels as partials/launch-analytics. --}}
@php
    $bars = [18, 26, 22, 31, 28, 40, 36, 52, 88, 100, 74, 58, 49, 55, 44, 38, 42, 35, 47, 39, 33, 41, 36, 30, 37, 45, 40, 34, 43, 48];
    $sources = [['Google', 34], ['X', 24], ['Reddit', 17], ['Newsletter', 14], ['Direct', 11]];
    $devices = [['Desktop', 61], ['Phone', 35], ['Tablet', 4]];
@endphp
<section {{ $attributes->merge(['class' => 'border-y border-line bg-tray']) }} aria-labelledby="pro-preview" data-reveal>
    <div class="mx-auto grid max-w-[90rem] grid-cols-1 items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[22rem_minmax(0,1fr)] lg:py-20">
        <div>
            <x-pro-badge size="md" />
            <h2 id="pro-preview" class="mt-4 text-[2rem] font-bold leading-[1.08] tracking-[-0.04em] sm:text-[2.5rem]">See what your launch really did.</h2>
            <p class="mt-3 text-ink-2">Pro shows how people found your app, which sites sent them and how many visited your site. The website audit shows what to fix before they arrive.</p>
            <ul class="mt-5 space-y-2.5 text-sm font-medium">
                @foreach (['Traffic sources by name', 'Daily views and website visits', 'Your best day and click-through rate', 'Full website audit with every fix'] as $point)
                    <li class="flex items-center gap-2.5"><x-icon name="check" :size="16" :stroke="2.25" /> {{ $point }}</li>
                @endforeach
            </ul>
            <a href="{{ route('pricing') }}" class="btn btn-primary btn-lg mt-7">Get Pro for {{ \App\Services\Pricing::dollars($pricing->priceFor('pro')) }}</a>
            <p class="mt-2.5 text-xs text-ink-2">One-time payment. No subscription.</p>
        </div>

        <figure class="tray min-w-0 !bg-surface-2">
            <figcaption class="flex items-center justify-between gap-3 px-3 pt-1.5 pb-2.5">
                <span class="text-sm font-semibold">Analytics</span>
                <span class="rounded-full bg-fill px-2.5 py-1 text-xs font-medium text-ink-2">Example data</span>
            </figcaption>
            <dl class="grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                @foreach (['Page views' => '1,284', 'Visits to your site' => '312', 'Click-through rate' => '24.3%', 'Upvotes' => '86'] as $label => $value)
                    <div class="card flex flex-col-reverse p-4">
                        <dt class="mt-0.5 text-xs text-ink-2">{{ $label }}</dt>
                        <dd class="text-[1.625rem] font-bold tabular-nums tracking-[-0.03em]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="card mt-1.5 p-5">
                <div class="flex items-baseline justify-between"><p class="text-sm font-semibold">Page views</p><p class="text-xs text-ink-2">30 days</p></div>
                <div class="mt-4 flex h-32 items-end gap-[2px] sm:gap-1" role="img" aria-label="Example chart: page views peak on launch day, then settle">
                    @foreach ($bars as $height)
                        <span class="flex-1 rounded-t-[3px] {{ $height === 100 ? 'bg-accent' : 'bg-ink opacity-80' }}" style="height: {{ $height }}%"></span>
                    @endforeach
                </div>
            </div>
            <div class="mt-1.5 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                @foreach (['Traffic sources' => $sources, 'Devices' => $devices] as $title => $rows)
                    <div class="card p-5">
                        <p class="text-sm font-semibold">{{ $title }}</p>
                        @foreach ($rows as [$label, $share])
                            <div class="mt-3">
                                <div class="flex justify-between text-sm"><span>{{ $label }}</span><span class="tabular-nums text-ink-2">{{ $share }}%</span></div>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-fill"><div class="h-full rounded-full {{ $loop->first ? 'bg-accent' : 'bg-ink' }}" style="width: {{ $share }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="card mt-1.5 flex flex-wrap items-center gap-x-5 gap-y-4 p-5">
                <div class="audit-ring" style="--score: 82" role="img" aria-label="Example score: 82 out of 100"><span>82</span></div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">Website audit</p>
                    <p class="mt-0.5 text-sm text-ink-2">Search, sharing, mobile and speed</p>
                </div>
                <ul class="grid gap-2 text-sm">
                    @foreach (['Add a share image' => 'close', 'Shorten your page title' => 'minus', 'Fits phone screens' => 'check'] as $label => $icon)
                        <li class="flex items-center gap-2"><x-icon :name="$icon" :size="14" :stroke="2.25" class="shrink-0 text-ink-2" /> {{ $label }}</li>
                    @endforeach
                </ul>
            </div>
        </figure>
    </div>
</section>
