@props(['variant' => 'neutral', 'icon' => null])
@php
    $variants = [
        'mandatory' => 'bg-highlight text-on-highlight',
        'info' => 'bg-info-bg text-info-text',
        'success' => 'bg-success-bg text-success-text',
        'warning' => 'bg-warning-bg text-warning-text',
        'danger' => 'bg-danger-bg text-danger-text',
        'neutral' => 'bg-neutral-bg text-neutral-text',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-sm px-2 py-0.5 text-xs font-bold', $variants[$variant] ?? $variants['neutral']]) }}>
    @if($icon)<x-ui.icon :name="$icon" />@endif{{ $slot }}
</span>
