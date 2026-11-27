@props(['type' => 'info', 'title' => null, 'dismissible' => false])
@php
    $types = [
        'info' => ['bg-info-bg text-info-text border-line', 'info-circle'],
        'success' => ['bg-success-bg text-success-text border-line', 'check-circle'],
        'warning' => ['bg-warning-bg text-warning-text border-line', 'exclamation-triangle'],
        'danger' => ['bg-danger-bg text-danger-text border-line', 'exclamation-circle'],
    ];
    [$classes, $icon] = $types[$type] ?? $types['info'];
@endphp
<div x-data="{ show: true }" x-show="show" role="{{ $type === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-md border p-3 text-sm', $classes]) }}>
    <x-ui.icon :name="$icon" class="mt-0.5 text-lg" />
    <div class="min-w-0 flex-1">@if($title)<p class="font-bold">{{ $title }}</p>@endif{{ $slot }}</div>
    @if($dismissible)<button type="button" class="cursor-pointer" x-on:click="show = false" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" /></button>@endif
</div>
