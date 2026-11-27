@props(['value' => 0, 'count' => null])
@php($value = max(0, min(5, (float) $value)))
<span {{ $attributes->class(['inline-flex items-center gap-1 text-xs']) }} role="img" aria-label="{{ __('ui.rating.out_of', ['value' => number_format($value, 1)]) }}">
    <span class="font-bold text-warning-text">{{ number_format($value, 1) }}</span>
    <span class="text-warning-text" aria-hidden="true">
        @for($i = 1; $i <= 5; $i++)<x-ui.icon :name="$value >= $i - 0.25 ? 'star' : ($value >= $i - 0.75 ? 'star-half-alt' : 'star')" :class="$value >= $i - 0.75 ? '' : 'opacity-30'" />@endfor
    </span>
    @if($count !== null)<span class="text-muted">{{ __('ui.rating.count', ['count' => $count]) }}</span>@endif
</span>
