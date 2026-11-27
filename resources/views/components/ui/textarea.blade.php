@props(['name' => null, 'rows' => 4])
@php($invalid = $name && $errors->has($name))
<textarea rows="{{ $rows }}" @if($name) name="{{ $name }}" id="{{ $name }}" @endif
    {{ $attributes->class(['block w-full rounded-sm border bg-surface px-3 py-2 text-sm text-ink placeholder:text-muted', $invalid ? 'border-danger' : 'border-line hover:border-muted']) }}>{{ $slot }}</textarea>
