{{-- A real Pro app's numbers, shown with its maker's permission. Renders nothing until there is one (see ProResults). --}}
@if ($paymentsAvailable && ($result = app(\App\Services\ProResults::class)->best()))
    @php($app = $result['product'])
    <section {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag)->merge(['class' => 'mx-auto mt-20 max-w-[90rem] px-4 sm:px-6']) }} aria-labelledby="pro-results" data-reveal>
        <div class="card grid grid-cols-1 gap-8 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] lg:items-center">
            <div>
                <p class="flex items-center gap-1.5 text-sm font-medium text-ink-2"><x-pro-badge icon-only class="!size-4" /> Real results from a Pro launch</p>
                <h2 id="pro-results" class="mt-3 text-[1.75rem] font-bold leading-[1.12] tracking-[-0.035em] sm:text-[2.125rem]">{{ $app->name }} got {{ number_format($app->clicks_count) }} visits to its website.</h2>
                <a href="{{ route('product', $app) }}" class="group mt-5 flex items-center gap-3">
                    <span class="app-icon size-12 shrink-0"><img src="{{ $app->logoUrl() }}" alt="" loading="lazy" width="48" height="48"></span>
                    <span class="min-w-0">
                        <span class="block truncate font-semibold group-hover:underline group-hover:underline-offset-4">{{ $app->name }}</span>
                        <span class="block truncate text-sm text-ink-2">{{ $app->user->is_admin ? 'Made by the RankedLaunch team' : 'By '.$app->user->name }} · Launched {{ $app->launch_date->format('M j, Y') }}</span>
                    </span>
                </a>
                <a href="{{ route('pricing') }}" class="btn btn-primary mt-6">See what Pro includes</a>
            </div>
            <div>
                <dl class="grid grid-cols-3 gap-1.5">
                    @foreach (['Page views' => $app->views_count, 'Website visits' => $app->clicks_count, 'Upvotes' => $app->votes_count] as $label => $value)
                        <div class="flex flex-col-reverse rounded-2xl bg-fill p-4">
                            <dt class="mt-0.5 text-xs text-ink-2">{{ $label }}</dt>
                            <dd class="text-[1.625rem] font-bold tabular-nums tracking-[-0.03em]">{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($result['sources'])
                    <p class="mt-5 text-sm font-semibold">Where visitors came from</p>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($result['sources'] as $row)
                            <li>
                                <div class="flex justify-between text-sm"><span>{{ $row['label'] }}</span><span class="tabular-nums text-ink-2">{{ round($row['share']) }}%</span></div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-fill"><div class="h-full rounded-full bg-ink" style="width: {{ $row['share'] }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-4 text-xs text-ink-2">Counted since launch and shared with the maker’s permission. Results vary. Pro adds visibility and never changes a rank.</p>
            </div>
        </div>
    </section>
@endif
