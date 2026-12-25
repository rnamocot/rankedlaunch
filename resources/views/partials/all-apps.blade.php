{{-- Homepage "All apps": every live launch and directory listing, newest first. Twelve shown, the rest behind "Show more". --}}
@if ($allApps->isNotEmpty())
    <section class="mx-auto mt-16 max-w-[90rem] px-4 sm:px-6" aria-labelledby="all-apps" data-feed-day>
        <div class="ios-section-header">
            <h2 id="all-apps" class="ios-section-title">All apps</h2>
            <a href="{{ route('discover') }}">Browse all {{ number_format($allAppsTotal) }}</a>
        </div>
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($allApps as $i => $product)
                <x-app-card :product="$product" :voted-ids="$votedIds" :hidden="$i >= 12" :data-more="$i >= 12" />
            @endforeach
        </ul>
        @if ($allApps->count() > 12)
            <button type="button" class="btn btn-outline mt-5 w-full" data-show-all>Show more apps</button>
        @endif
    </section>
@endif
