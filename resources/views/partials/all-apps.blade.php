{{-- Homepage "All apps": every live launch and directory listing, newest first. Ten shown, the rest behind "Show more". --}}
@if ($allApps->isNotEmpty())
    <section class="mt-10" data-feed-day>
        <h2 class="group-header">
            <span>All apps</span>
            <a href="{{ route('discover') }}" class="text-[0.8125rem] font-normal text-ink-2 hover:text-ink">Browse all {{ number_format($allAppsTotal) }}</a>
        </h2>
        <div class="tray" data-reveal>
            <ol class="card overflow-hidden">
                @foreach ($allApps as $i => $product)
                    <x-product-row :product="$product" :voted-ids="$votedIds" :hidden="$i >= 10" />
                @endforeach
            </ol>
        </div>
        @if ($allApps->count() > 10)
            <button type="button" class="mt-2 w-full rounded-xl py-2 text-sm font-medium text-ink-2 hover:bg-fill hover:text-ink" data-show-all>
                Show more apps
            </button>
        @elseif ($allAppsTotal > $allApps->count())
            <a href="{{ route('discover') }}" class="mt-2 block w-full rounded-xl py-2 text-center text-sm font-medium text-ink-2 hover:bg-fill hover:text-ink">Browse all {{ number_format($allAppsTotal) }} apps</a>
        @endif
    </section>
@endif
