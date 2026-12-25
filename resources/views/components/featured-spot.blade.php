@props(['products'])
{{--
    Sponsor-style "Featured" card: an orange ribbon, one featured app at a time (logo, name,
    tagline, Visit), dots and arrows to rotate through them. Auto-advances every 6s unless
    hovered, focused or reduced motion is on (see [data-featured-spot] in app.js).
    Highlight: a slow orange light tracing the border, a drifting warm glow behind the content,
    a halo on the logo and a thin progress line for the auto-advance (.featured-spot in app.css).
    With no featured apps it's an honest "this spot is open" card, never a fake app.
--}}
@php($getFeatured = $paymentsAvailable ? route('pricing') : 'mailto:'.config('rankedlaunch.contact_email').'?subject='.rawurlencode('Feature my app on RankedLaunch'))
<section {{ $attributes->merge(['class' => 'card featured-spot relative overflow-visible px-4 pt-9 pb-3']) }} data-featured-spot aria-roledescription="carousel" aria-label="Featured apps">
    <span class="featured-glow" aria-hidden="true"><span></span></span>
    <span class="featured-ribbon">Featured</span>

    @forelse ($products as $i => $product)
        <div data-slide @if ($i > 0) hidden @endif aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $products->count() }}">
            <a href="{{ route('product', $product) }}" class="group flex items-start gap-3">
                <span class="app-icon featured-logo size-12 shrink-0"><img src="{{ $product->logoUrl() }}" alt="" loading="lazy" width="48" height="48"></span>
                <span class="min-w-0">
                    <span class="block truncate text-[0.9375rem] font-semibold tracking-[-0.015em] group-hover:underline group-hover:decoration-ink-3 group-hover:underline-offset-4">{{ $product->name }}</span>
                    <span class="mt-0.5 line-clamp-2 text-xs leading-snug text-ink-2">{{ $product->tagline }}</span>
                </span>
            </a>
            <a href="{{ $product->outboundUrl() }}" target="_blank" rel="{{ $product->linkRel() }} sponsored" data-track-click="{{ route('click', $product) }}"
               class="btn btn-primary btn-sm mt-3.5 w-full">
                Visit <x-icon name="arrow-up-right" :size="14" :stroke="2" />
            </a>
        </div>
    @empty
        <div class="flex items-start gap-3">
            <span class="grid size-12 shrink-0 place-items-center rounded-[0.8rem] border border-dashed border-ink-3 text-ink-3"><x-icon name="plus" :size="18" :stroke="2" /></span>
            <span class="min-w-0">
                <span class="block text-[0.9375rem] font-semibold tracking-[-0.015em]">Your app here</span>
                <span class="mt-0.5 block text-xs leading-snug text-ink-2">This spot is open. Featured apps sit at the top of the homepage for every visitor.</span>
            </span>
        </div>
        <a href="{{ $getFeatured }}" class="btn btn-primary btn-sm mt-3.5 w-full">Get featured</a>
    @endforelse

    @if ($products->count() > 1)
        <span class="featured-progress" aria-hidden="true"><span data-progress></span></span>
        <div class="mt-3 flex items-center justify-center gap-2 text-ink-3">
            <button type="button" data-prev class="grid size-6 place-items-center rounded-full hover:bg-fill hover:text-ink" aria-label="Previous featured app"><x-icon name="chevron-left" :size="14" :stroke="2.25" /></button>
            <span class="flex items-center gap-1.5">
                @foreach ($products as $i => $product)
                    <button type="button" data-dot aria-label="Show {{ $product->name }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}"
                            class="h-1.5 w-1.5 rounded-full bg-ink-3/50 transition-all duration-300 aria-[current=true]:w-4 aria-[current=true]:bg-accent"></button>
                @endforeach
            </span>
            <button type="button" data-next class="grid size-6 place-items-center rounded-full hover:bg-fill hover:text-ink" aria-label="Next featured app"><x-icon name="chevron-right" :size="14" :stroke="2.25" /></button>
        </div>
    @endif

    <p class="mt-2.5 text-center text-[0.6875rem] text-ink-2">
        Want your app here? <a href="{{ $getFeatured }}" class="font-semibold text-accent hover:underline">Get featured</a>
    </p>
</section>
