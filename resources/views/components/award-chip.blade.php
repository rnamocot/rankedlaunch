@props(['award'])
{{-- Small award pill for lists: dark capsule, orange medal, e.g. "#1 Week" --}}
@if ($award)
    <span {{ $attributes->class(['award-chip']) }} title="{{ $award['label'] }}">
        <x-icon name="medal" :size="11" :stroke="2.25" class="award-chip-medal" />{{ $award['short'] }}
    </span>
@endif
