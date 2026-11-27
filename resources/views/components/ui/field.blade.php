@props(['label' => null, 'name' => null, 'hint' => null, 'required' => false, 'error' => null])
@php($error ??= $name ? $errors->first($name) : null)
<div {{ $attributes->class(['space-y-1']) }}>
    @if($label)
        <label @if($name) for="{{ $name }}" @endif class="block text-sm font-bold text-ink">
            {{ $label }}@if($required)<span class="text-danger-text" aria-hidden="true"> *</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if($hint && ! $error)<p class="text-xs text-muted">{{ $hint }}</p>@endif
    @if($error)<p class="text-xs font-bold text-danger-text" role="alert"><x-ui.icon name="exclamation-circle" /> {{ $error }}</p>@endif
</div>
