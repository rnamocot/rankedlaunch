<x-layout :title="'Maker leaderboard · '.$periods[$period]" description="The makers earning the most upvotes on RankedLaunch, the community members supporting the most launches, the longest daily streaks, and everyone who has joined.">
    @php
        $podium = $makers->take(3);
        $rest = $makers->slice(3)->values();
    @endphp

    <section class="mx-auto max-w-[90rem] px-4 pt-12 pb-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="large-title">Makers</h1>
                <p class="mt-3 text-ink-2">Who’s shipping, who’s supporting, and who shows up every day.</p>
            </div>
            <nav class="segmented" aria-label="Period">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('leaderboard', $key === 'all-time' ? [] : $key) }}" @if($key === $period) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    <div class="mx-auto grid max-w-[90rem] grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section data-reveal>
            <h2 class="group-header"><span>Top makers</span><span class="text-[0.8125rem] font-normal text-ink-2">Upvotes on their launches</span></h2>

            @if ($makers->isEmpty())
                <div class="card px-6 py-14 text-center">
                    <p class="font-semibold">No launches {{ $period === 'month' ? 'this month' : '' }} yet</p>
                    <p class="mt-1 text-sm text-ink-2">Launch now and lead the board.</p>
                    <a href="{{ route('submit') }}" class="btn btn-primary btn-sm mt-5">Launch your product</a>
                </div>
            @else
                {{-- Podium: the top three on 3D blocks (2nd, 1st, 3rd), see .podium in app.css --}}
                <div class="podium">
                    <ol class="podium-row">
                        @foreach ($podium as $i => $maker)
                            <li class="podium-col podium-place-{{ $i + 1 }}" style="--delay: {{ [0.15, 0, 0.3][$i] }}s">
                                <a href="{{ $maker->profileUrl() }}" class="group flex flex-col items-center text-center">
                                    <span class="podium-person">
                                        <x-avatar :user="$maker" class="{{ $i === 0 ? 'size-16 sm:size-20' : 'size-12 sm:size-16' }} text-lg ring-4 ring-[var(--surface)]" />
                                        <span class="mt-2 block max-w-full truncate text-sm font-semibold tracking-[-0.015em] group-hover:underline group-hover:underline-offset-4 sm:text-[0.9375rem]">{{ $maker->name }}@if ($maker->isProMaker()) <x-pro-badge icon-only class="!size-3.5" />@endif</span>
                                        <span class="block max-w-full truncate text-xs text-ink-2">{{ number_format((int) $maker->earned) }} upvotes · {{ $maker->launches }} {{ Str::plural('launch', $maker->launches) }}</span>
                                    </span>
                                    <span class="podium-box" aria-hidden="true">
                                        <span class="podium-face podium-top"></span>
                                        <span class="podium-face podium-left"></span>
                                        <span class="podium-face podium-right"></span>
                                        <span class="podium-face podium-front"><span class="podium-rank">{{ $i + 1 }}</span></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if ($rest->isNotEmpty())
                    <ol class="card mt-3 overflow-hidden" start="4">
                        @foreach ($rest as $i => $maker)
                            <li class="list-row" style="--inset: 6.5rem">
                                <a href="{{ $maker->profileUrl() }}" class="flex items-center gap-4 px-4 py-3 hover:bg-surface-2 sm:px-5">
                                    <span class="w-6 shrink-0 text-right text-[0.9375rem] font-semibold tabular-nums text-ink-2">{{ $i + 4 }}</span>
                                    <x-avatar :user="$maker" class="size-10 text-sm" />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-2">
                                            <span class="flex min-w-0 items-center gap-1"><span class="truncate text-[0.9375rem] font-semibold">{{ $maker->name }}</span>@if ($maker->isProMaker())<x-pro-badge icon-only class="!size-3.5" />@endif</span>
                                            @if ($maker->currentStreak() > 1)
                                                <span class="inline-flex items-center gap-0.5 text-xs font-medium text-ink-2" title="Daily streak"><x-icon name="flame" :size="13" class="text-[var(--accent)]" />{{ $maker->currentStreak() }}</span>
                                            @endif
                                        </span>
                                        <span class="block truncate text-sm text-ink-2">{{ '@'.$maker->username }} · {{ $maker->launches }} {{ Str::plural('launch', $maker->launches) }}</span>
                                    </span>
                                    <span class="text-right">
                                        <span class="block text-[0.9375rem] font-semibold tabular-nums">{{ number_format((int) $maker->earned) }}</span>
                                        <span class="block text-xs text-ink-2">upvotes</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            @endif
        </section>

        <aside class="space-y-8" data-float-sidebar>
            <section data-reveal>
                <h2 class="group-header"><span>Top supporters</span><span class="text-[0.8125rem] font-normal text-ink-2">Upvotes given</span></h2>
                <ol class="card overflow-hidden">
                    @forelse ($supporters as $i => $user)
                        <li class="list-row" style="--inset: 3.75rem">
                            <a href="{{ $user->profileUrl() }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-surface-2">
                                <x-avatar :user="$user" class="size-8 text-xs" />
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $user->name }}</span>
                                <span class="text-xs font-medium tabular-nums text-ink-2">{{ number_format($user->given) }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-ink-2">No upvotes yet.</li>
                    @endforelse
                </ol>
            </section>

            <section data-reveal>
                <h2 class="group-header"><span>Longest streaks</span><span class="text-[0.8125rem] font-normal text-ink-2">Days in a row</span></h2>
                <ol class="card overflow-hidden">
                    @forelse ($streaks as $user)
                        <li class="list-row" style="--inset: 3.75rem">
                            <a href="{{ $user->profileUrl() }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-surface-2">
                                <x-avatar :user="$user" class="size-8 text-xs" />
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $user->name }}</span>
                                <span class="inline-flex items-center gap-1 text-xs font-semibold tabular-nums"><x-icon name="flame" :size="14" class="text-[var(--accent)]" />{{ $user->streak_days }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-ink-2">Visit two days in a row to start a streak.</li>
                    @endforelse
                </ol>
                <p class="mt-2 px-1 text-xs text-ink-3">A streak counts each UTC day you visit while signed in.</p>
            </section>
        </aside>
    </div>

    {{-- Everyone who has signed up, newest first --}}
    <section id="members" class="mx-auto mt-14 max-w-[90rem] scroll-mt-24 px-4 sm:px-6" data-reveal>
        <h2 class="group-header">
            <span>All members</span>
            <span class="text-[0.8125rem] font-normal text-ink-2">{{ number_format($members->total()) }} {{ Str::plural('member', $members->total()) }} · newest first</span>
        </h2>
        <ul class="tray grid grid-cols-2 gap-1.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
            @foreach ($members as $member)
                <li>
                    <a href="{{ $member->profileUrl() }}" class="card card-hover flex h-full flex-col items-center px-3 py-4 text-center">
                        <x-avatar :user="$member" class="size-12 text-sm" />
                        <span class="mt-2.5 block max-w-full truncate text-sm font-semibold">{{ $member->name }}</span>
                        <span class="block max-w-full truncate text-xs text-ink-2">{{ '@'.$member->username }}</span>
                        <span class="meta mt-2 flex flex-wrap justify-center text-[0.6875rem]">
                            @if ($member->launches)<span>{{ $member->launches }} {{ Str::plural('launch', $member->launches) }}</span>@endif
                            <span>Joined {{ $member->created_at->format('M Y') }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $members->links() }}</div>
    </section>
</x-layout>
