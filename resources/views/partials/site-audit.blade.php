{{-- Website audit for one launch (data from App\Services\SiteAudit). Free: score and top problems. Pro: everything. --}}
<section id="audit" class="scroll-mt-24">
    <h2 class="group-header">
        <span class="inline-flex items-center gap-2">Website audit @if ($auditFull && $product->isPro())<x-pro-badge />@endif</span>
        @if ($audit)<span class="text-xs font-normal text-ink-2">Checked {{ $product->audited_at->diffForHumans() }}</span>@endif
    </h2>
    @error('audit')<p class="field-error mb-3 px-1">{{ $message }}</p>@enderror

    @if (! $audit)
        <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            <div class="flex-1">
                <p class="font-semibold">Is {{ $product->host() }} ready for visitors?</p>
                <p class="mt-0.5 text-sm text-ink-2">Get a score out of 100 for search, sharing, mobile and speed, with your {{ \App\Services\SiteAudit::FREE_ISSUES }} biggest problems and how to fix them. Free, takes a few seconds.</p>
            </div>
            <form method="POST" action="{{ route('launch.audit', $product) }}" class="shrink-0">@csrf<button class="btn btn-primary w-full">Check my website</button></form>
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-5 p-5">
                <div class="audit-ring" style="--score: {{ $audit['score'] }}" role="img" aria-label="Score {{ $audit['score'] }} out of 100"><span>{{ $audit['score'] }}</span></div>
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-bold tracking-[-0.02em]">{{ $audit['label'] }}
                        @if ($audit['change'])<span class="ml-1 text-sm font-semibold tabular-nums text-ink-2">{{ $audit['change'] > 0 ? '↑' : '↓' }} {{ abs($audit['change']) }} since last check</span>@endif
                    </p>
                    <p class="mt-0.5 text-sm text-ink-2">{{ $product->host() }} passed {{ $audit['passedCount'] }} of {{ $audit['total'] }} checks.</p>
                </div>
                @if ($auditCanRun)
                    <form method="POST" action="{{ route('launch.audit', $product) }}" class="max-sm:basis-full">@csrf<button class="btn btn-secondary btn-sm">Check again</button></form>
                @else
                    <p class="text-xs text-ink-2 max-sm:basis-full">Next free check {{ $product->audited_at->copy()->addDays(\App\Services\SiteAudit::FREE_EVERY_DAYS)->format('M j') }}</p>
                @endif
            </div>

            @if ($audit['issues'])
                <p class="border-t border-line px-5 pt-4 text-sm font-semibold">{{ $audit['locked'] ? 'Fix these first' : 'To fix' }}</p>
                <ul>
                    @foreach ($audit['issues'] as $check)
                        <li class="list-row flex gap-3.5 px-5 py-4">
                            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full {{ $check['status'] === 'fail' ? 'bg-ink text-on-ink' : 'ring-1 ring-ink-3' }}"><x-icon :name="$check['status'] === 'fail' ? 'close' : 'minus'" :size="11" :stroke="2.75" /></span>
                            <span class="min-w-0 text-sm">
                                <span class="font-semibold">{{ $check['name'] }}</span> <span class="text-xs text-ink-2">{{ $check['group'] }}</span>
                                <span class="mt-0.5 block break-words text-ink-2">{{ $check['found'] }}</span>
                                <span class="mt-1 block break-words">{{ $check['fix'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="border-t border-line px-5 py-4 text-sm">Nothing to fix. Nice work.</p>
            @endif

            @if ($audit['passed'])
                <details class="border-t border-line">
                    <summary class="cursor-pointer px-5 py-4 text-sm font-semibold">{{ $audit['passedCount'] }} checks passed</summary>
                    <ul class="grid gap-x-6 gap-y-2 px-5 pb-5 text-sm sm:grid-cols-2">
                        @foreach ($audit['passed'] as $check)
                            <li class="flex items-center gap-2 text-ink-2"><x-icon name="check" :size="14" :stroke="2.25" class="shrink-0 text-ink" /> {{ $check['name'] }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if (! $auditFull)
                <div class="flex flex-col gap-4 border-t border-line bg-surface-2 p-5 sm:flex-row sm:items-center">
                    <div class="flex-1 text-sm">
                        <p class="font-semibold">{{ $audit['locked'] ? $audit['locked'].' more '.Str::plural('problem', $audit['locked']).' found' : 'Keep your score up' }}</p>
                        <p class="mt-0.5 text-ink-2">Pro shows {{ $audit['locked'] ? 'every problem with its fix, and lets' : 'every check and lets' }} you check again as often as you like.</p>
                    </div>
                    <form method="POST" action="{{ route('launch.upgrade', $product) }}" class="shrink-0">@csrf<button class="btn btn-primary w-full">Unlock the full audit</button></form>
                </div>
            @endif
        </div>
    @endif
</section>
