@props(['product', 'votedIds' => [], 'zero' => null])
{{-- With no upvotes yet it invites the first one instead of showing 0 ($zero overrides the short label). --}}
@php
    $voted = isset($votedIds[$product->id]);
    $zero ??= $product->launch_date?->isToday() ? 'Be first' : 'Upvote';
    $label = "Upvote {$product->name}";
    $zeroLabel = Str::endsWith(Str::lower($zero), 'upvote') ? "{$zero} {$product->name}" : "{$zero}: upvote {$product->name}";
@endphp
<button type="button"
    {{ $attributes->merge(['class' => 'vote']) }}
    data-vote="{{ $product->slug }}"
    data-url="{{ route('vote', $product) }}"
    @guest data-login="{{ route('login') }}" data-remember="{{ route('vote.remember', $product) }}" @endguest
    aria-pressed="{{ $voted ? 'true' : 'false' }}"
    data-label="{{ $label }}" data-zero-label="{{ $zeroLabel }}"
    aria-label="{{ $product->votes_count ? $label : $zeroLabel }}">
    <x-icon name="chevron-up" :size="18" :stroke="2.25" class="-mb-0.5" />
    <span data-count data-zero="{{ $zero }}">{{ $product->votes_count ? number_format($product->votes_count) : $zero }}</span>
</button>
