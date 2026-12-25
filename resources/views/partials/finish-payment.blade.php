{{-- Someone opened checkout and left. $product is null when they were buying Pro before submitting an app. --}}
@php
    $price = \App\Services\Pricing::dollars($pricing->priceFor('pro'));
    $waiting = $product?->status === 'awaiting_payment';
@endphp
<section id="finish-payment" class="card scroll-mt-24 p-5 sm:p-6" aria-labelledby="finish-payment-title">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-2 text-xs font-semibold text-accent"><x-icon name="clock" :size="14" :stroke="2" /> Payment not finished</p>
            <h2 id="finish-payment-title" class="mt-1.5 text-lg font-bold tracking-[-0.02em]">{{ $product ? "Finish upgrading {$product->name} to Pro" : 'Finish getting Pro' }}</h2>
            <p class="mt-1 text-sm text-ink-2">
                You haven’t been charged. {{ $waiting ? "{$product->name} won’t launch until you pay or switch to Free. " : '' }}Pro is {{ $price }}, one time, with a full refund if we don’t approve your app.
            </p>
        </div>
        <div class="flex shrink-0 flex-col gap-2 sm:w-52">
            @if ($product)
                <form method="POST" action="{{ route('launch.upgrade', $product) }}">@csrf<button class="btn btn-primary w-full">Pay {{ $price }}</button></form>
            @else
                <a href="{{ route('pro.buy') }}" class="btn btn-primary w-full">Pay {{ $price }}</a>
            @endif
            @if ($waiting)
                <a href="{{ route('submit.plan', $product) }}" class="btn btn-secondary w-full">Launch free instead</a>
            @endif
        </div>
    </div>
    <p class="mt-4 border-t border-line pt-3 text-xs text-ink-2">Trouble paying? Email <a href="mailto:{{ config('rankedlaunch.contact_email') }}" class="font-medium text-ink underline underline-offset-2">{{ config('rankedlaunch.contact_email') }}</a> and we’ll sort it out.</p>
</section>
