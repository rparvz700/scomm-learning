@props(['value' => 0, 'label' => null, 'showValue' => true])
@php($value = max(0, min(100, (int) $value)))
<div {{ $attributes }}>
    <div class="h-1.5 overflow-hidden rounded-full bg-progress-track" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $label ?? __('ui.course.progress') }}">
        <span class="block h-full bg-progress" style="width: {{ $value }}%"></span>
    </div>
    @if($showValue)<p class="mt-1 text-xs text-muted">{{ $label ?? $value.'%' }}</p>@endif
</div>
