@props(['label' => 'Pro', 'size' => 'sm', 'iconOnly' => false])
@if ($iconOnly)
    {{-- Just the blue verified seal, for next to a maker's name --}}
    <svg viewBox="0 0 16 16" {{ $attributes->class(['pro-badge-seal inline-block shrink-0 align-[-0.125em]']) }} role="img" aria-label="Pro maker"><title>Pro maker</title><path d="M8 .9l1.8 1.4 2.3-.2.6 2.2 2 1.2-.9 2.1.9 2.1-2 1.2-.6 2.2-2.3-.2L8 15.1l-1.8-1.4-2.3.2-.6-2.2-2-1.2.9-2.1-.9-2.1 2-1.2.6-2.2 2.3.2z"/><path d="M5.4 8.2l1.8 1.8 3.5-3.6" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
@else
<span {{ $attributes->class(['pro-badge', 'pro-badge-md' => $size === 'md']) }} title="Launched on the Pro plan">
    <svg viewBox="0 0 16 16" aria-hidden="true" class="pro-badge-seal"><path d="M8 .9l1.8 1.4 2.3-.2.6 2.2 2 1.2-.9 2.1.9 2.1-2 1.2-.6 2.2-2.3-.2L8 15.1l-1.8-1.4-2.3.2-.6-2.2-2-1.2.9-2.1-.9-2.1 2-1.2.6-2.2 2.3.2z"/><path d="M5.4 8.2l1.8 1.8 3.5-3.6" fill="none" stroke="var(--surface)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    {{ $label }}
</span>
@endif
