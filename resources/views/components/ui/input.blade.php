@props(['name' => null, 'type' => 'text', 'invalid' => null])
@php($invalid ??= $name && $errors->has($name))
<input type="{{ $type }}" @if($name) name="{{ $name }}" id="{{ $name }}" @endif
    {{ $attributes->class(['block h-10 w-full rounded-sm border bg-surface px-3 text-sm text-ink placeholder:text-muted', $invalid ? 'border-danger' : 'border-line hover:border-muted']) }}
    @if($invalid) aria-invalid="true" @endif>
