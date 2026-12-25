{{-- Launch hub, Pro only: let the maker offer their real numbers for the homepage showcase --}}
@php($ready = app(\App\Services\ProResults::class)->ready($product))
<section id="showcase" class="scroll-mt-24">
    <h2 class="group-header">Get featured with your results</h2>
    <form method="POST" action="{{ route('launch.showcase', $product) }}" class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        @csrf
        <div class="flex-1">
            <p class="font-semibold">{{ $product->showcase_results ? 'You’re sharing your results' : 'Show your results on our homepage' }}</p>
            <p class="mt-0.5 text-sm text-ink-2">
                We may show {{ $product->name }}’s page views, website visits, upvotes and traffic sources on the homepage and pricing page. It links to your app page.
                @unless ($ready) It can appear once you reach {{ \App\Services\ProResults::MIN_VIEWS }} views and {{ \App\Services\ProResults::MIN_VISITS }} website visits. @endunless
            </p>
        </div>
        <button name="share" value="{{ $product->showcase_results ? 0 : 1 }}" class="btn {{ $product->showcase_results ? 'btn-secondary' : 'btn-primary' }} shrink-0">{{ $product->showcase_results ? 'Stop sharing' : 'Share my results' }}</button>
    </form>
</section>
