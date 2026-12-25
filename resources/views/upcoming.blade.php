<x-layout title="Upcoming launches" description="Products launching soon on RankedLaunch. See what's coming up and get notified the day each one goes live.">
    @php
        $total = $days->sum(fn ($products) => $products->count());
        $week = collect(range(1, 7))->map(fn ($i) => today()->addDays($i));
    @endphp

    <section class="mx-auto max-w-[90rem] px-4 pt-12 pb-8 sm:px-6">
        <h1 class="large-title">Upcoming</h1>
        <p class="mt-3 max-w-2xl text-ink-2">Launches scheduled for the coming days. Tap <span class="font-medium text-ink">Notify me</span> and we’ll tell you when one goes live, so you can be among the first to try it and vote.</p>
    </section>

    <div class="mx-auto grid max-w-[90rem] grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-10">
            @forelse ($days as $date => $products)
                @php($day = \Illuminate\Support\Carbon::parse($date))
                <section id="day-{{ $date }}" class="scroll-mt-24" data-reveal>
                    <header class="mb-3 flex items-center gap-3.5 px-1">
                        <span class="upcoming-date">
                            <span>{{ $day->format('M') }}</span>
                            <span>{{ $day->format('j') }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[1.0625rem] font-bold tracking-[-0.02em]">{{ $day->isTomorrow() ? 'Tomorrow' : $day->format('l') }}</span>
                            <span class="block text-xs text-ink-2">Goes live at <x-local-time :at="$day->copy()->utc()->startOfDay()" /> · {{ $products->count() }} {{ Str::plural('launch', $products->count()) }}</span>
                        </span>
                    </header>
                    <ul class="tray grid grid-cols-1 gap-1.5 md:grid-cols-2">
                        @foreach ($products as $product)
                            <li class="card flex flex-col p-4">
                                <div class="flex items-start gap-3.5">
                                    <span class="app-icon size-12 shrink-0"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="48" height="48"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[0.9375rem] font-semibold tracking-[-0.015em]">{{ $product->name }}</span>
                                        <span class="mt-0.5 line-clamp-2 text-sm leading-snug text-ink-2">{{ $product->tagline }}</span>
                                    </span>
                                </div>
                                <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                    <span class="meta flex min-w-0">
                                        @if ($product->category)<span class="truncate">{{ $product->category->name }}</span>@endif
                                        <span class="shrink-0">{{ $product->pricingLabel() }}</span>
                                        @if ($product->launch_reminders_count)<span class="shrink-0">{{ $product->launch_reminders_count }} waiting</span>@endif
                                    </span>
                                    <x-toggle-button :url="route('remind', $product)" :active="isset($remindedIds[$product->id])" icon="bell" on="Notifying" off="Notify me" :label="'Notify me when '.$product->name.' launches'" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <div class="card px-6 py-14 text-center">
                    <p class="font-semibold">Nothing scheduled yet</p>
                    <p class="mt-1 text-sm text-ink-2">Pick a date now and you’ll be the first thing people see here.</p>
                    <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-5">Schedule your launch</a>
                </div>
            @endforelse
        </div>

        <aside class="space-y-8 lg:sticky lg:top-20 lg:self-start">
            <section data-reveal>
                <h2 class="group-header"><span>Next 7 days</span><span class="text-[0.8125rem] font-normal text-ink-2">{{ $total }} scheduled</span></h2>
                <ol class="card grid grid-cols-7 gap-px overflow-hidden bg-line p-0">
                    @foreach ($week as $day)
                        @php($count = $days->get($day->toDateString())?->count() ?? 0)
                        <li class="bg-surface">
                            <a @if ($count) href="#day-{{ $day->toDateString() }}" @endif class="flex flex-col items-center py-3 {{ $count ? 'hover:bg-surface-2' : '' }}" title="{{ $day->format('D, M j') }}: {{ $count }} {{ Str::plural('launch', $count) }}">
                                <span class="text-[0.625rem] font-semibold uppercase text-ink-2">{{ $day->format('D') }}</span>
                                <span class="mt-0.5 text-sm font-semibold tabular-nums">{{ $day->format('j') }}</span>
                                <span class="mt-1.5 grid size-5 place-items-center rounded-full text-[0.625rem] font-bold tabular-nums {{ $count ? 'bg-ink text-on-ink' : 'text-ink-3' }}">{{ $count ?: '·' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="card p-5" data-reveal>
                <p class="font-semibold">Launching something soon?</p>
                <p class="mt-1 text-sm text-ink-2">Book any open day. Your page goes live at the start of that day.</p>
                <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-4 w-full">Pick your launch day</a>
            </div>
        </aside>
    </div>
</x-layout>
