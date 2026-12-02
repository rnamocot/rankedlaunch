@props(['award', 'size' => 'md'])
{{-- Hanging award ribbon with a notched tail: medal, rank and period. Used on product pages and Winners. --}}
@if ($award)
    <span {{ $attributes->class(['award-ribbon', 'award-ribbon-sm' => $size === 'sm', 'award-ribbon-gold' => $award['rank'] === 1]) }} title="{{ $award['label'] }}" role="img" aria-label="{{ $award['label'] }}">
        <x-icon name="medal" :size="$size === 'sm' ? 12 : 15" :stroke="2.25" class="award-ribbon-medal" />
        <span class="award-ribbon-rank">#{{ $award['rank'] }}</span>
        <span class="award-ribbon-period">{{ $award['period'] }}</span>
    </span>
@endif
