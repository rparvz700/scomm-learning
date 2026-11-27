@props(['name' => null])
@php($invalid = $name && $errors->has($name))
<select @if($name) name="{{ $name }}" id="{{ $name }}" @endif
    {{ $attributes->class(['block h-10 w-full rounded-sm border bg-surface px-3 text-sm text-ink', $invalid ? 'border-danger' : 'border-line hover:border-muted']) }}>{{ $slot }}</select>
