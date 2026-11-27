@props([
    'variant' => 'primary',   // primary | accent | outline | ghost | danger
    'size' => 'md',           // md | sm
    'href' => null,
    'type' => 'button',
    'block' => false,
    'icon' => null,
])
@php
    $variants = [
        'primary' => 'bg-brand text-on-brand hover:bg-brand-hover border-transparent',
        'accent'  => 'bg-accent text-on-accent hover:bg-blue-300 border-transparent',
        'outline' => 'bg-surface text-outline border-outline hover:bg-outline-hover',
        'ghost'   => 'bg-transparent text-outline border-transparent hover:bg-outline-hover',
        'danger'  => 'bg-danger text-white hover:opacity-90 border-transparent',
    ];
    $sizes = ['md' => 'h-10 px-4 text-sm', 'sm' => 'h-8 px-3 text-xs'];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-sm border font-bold whitespace-nowrap transition duration-150 ease-out hover:-translate-y-px active:translate-y-0 active:scale-[.97] cursor-pointer no-underline disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($block ? ' w-full' : '');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if($icon)<x-ui.icon :name="$icon" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if($icon)<x-ui.icon :name="$icon" />@endif{{ $slot }}</button>
@endif
