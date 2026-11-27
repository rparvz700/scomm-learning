@props(['name' => '', 'size' => 'md', 'src' => null])
@php
    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-9 text-sm', 'lg' => 'size-14 text-lg'];
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
@endphp
<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-500 font-bold text-navy-900', $sizes[$size] ?? $sizes['md']]) }} @if($name) title="{{ $name }}" @endif>
    @if($src)<img src="{{ $src }}" alt="" class="size-full object-cover">@else{{ $initials }}@endif
</span>
