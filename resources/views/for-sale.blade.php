<x-layout title="Apps for sale" description="Buy a working app from its maker. See the price, reported revenue and what's included, then message the seller directly." :noindex="$listings->isEmpty()">
    <section class="mx-auto flex max-w-[90rem] flex-wrap items-end justify-between gap-5 px-4 pt-12 pb-8 sm:px-6">
        <div>
            <h1 class="large-title">Apps for sale</h1>
            <p class="mt-3 max-w-2xl text-ink-2">Working apps, sold by the people who made them. Message the maker directly. RankedLaunch takes no commission.</p>
        </div>
        @if ($listings->total() > 1)
            <form method="GET" class="flex items-center gap-2">
                <label for="sort" class="text-xs text-ink-2">Sort</label>
                <select id="sort" name="sort" class="input !h-9 !w-auto !text-sm" onchange="this.form.submit()">
                    @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
                </select>
            </form>
        @endif
    </section>

    <div class="mx-auto max-w-[90rem] px-4 sm:px-6">
        @if ($listings->isNotEmpty())
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($listings as $listing)
                    @php($app = $listing->product)
                    <li class="card card-hover group relative flex flex-col p-5">
                        <div class="flex items-start gap-3.5">
                            <span class="app-icon size-12 shrink-0"><img src="{{ $app->logoUrl() }}" alt="" loading="lazy" width="48" height="48"></span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('product', $app) }}#for-sale" class="block truncate font-semibold tracking-[-0.015em] after:absolute after:inset-0">{{ $app->name }}</a>
                                <p class="truncate text-xs text-ink-2">{{ $app->category?->name ?? 'App' }} · by {{ $app->user->name }}</p>
                            </div>
                            <p class="text-xl font-bold tabular-nums tracking-[-0.03em]">${{ number_format($listing->price) }}</p>
                        </div>
                        <p class="mt-3 line-clamp-2 text-sm leading-snug text-ink-2">{{ $app->tagline }}</p>
                        <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                            <div class="rounded-xl bg-fill px-3 py-2.5"><dt class="text-xs text-ink-2">Revenue a month</dt><dd class="font-semibold tabular-nums">{{ $listing->monthly_revenue === null ? 'Not shared' : '$'.number_format($listing->monthly_revenue) }}</dd></div>
                            <div class="rounded-xl bg-fill px-3 py-2.5"><dt class="text-xs text-ink-2">Users a month</dt><dd class="font-semibold tabular-nums">{{ $listing->monthly_users === null ? 'Not shared' : number_format($listing->monthly_users) }}</dd></div>
                        </dl>
                        <p class="mt-auto pt-4 text-xs text-ink-2">Includes {{ Str::lower(implode(', ', $listing->includedLabels())) }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8">{{ $listings->links() }}</div>
            <p class="mt-8 text-xs leading-relaxed text-ink-2">Revenue and users are reported by sellers and not checked by RankedLaunch. Ask for proof, and use an escrow service to pay.</p>
        @else
            <div class="card px-6 py-14 text-center">
                <p class="text-lg font-semibold">No apps for sale right now</p>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-2">Ready to move on from one of yours? Pro makers can list a live app with a price and hear from buyers directly.</p>
                <a href="{{ auth()->check() ? route('dashboard').'#launches' : route('pricing') }}" class="btn btn-primary mt-5">{{ auth()->check() ? 'Choose an app to sell' : 'See what’s in Pro' }}</a>
            </div>
        @endif
    </div>
</x-layout>
