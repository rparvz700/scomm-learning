@props(['title', 'open' => false, 'meta' => null])
<div x-data="accordion({{ $open ? 'true' : 'false' }})" {{ $attributes->class(['border border-line bg-surface first:rounded-t-sm last:rounded-b-sm [&:not(:first-child)]:-mt-px']) }}>
    <button type="button" x-on:click="toggle" :aria-expanded="open" class="flex w-full cursor-pointer items-center justify-between gap-3 bg-surface-2 px-4 py-3 text-start font-bold text-ink">
        <span><x-ui.icon name="angle-down" class="me-2 transition-transform" x-bind:class="open ? '' : '-rotate-90 rtl:rotate-90'" />{{ $title }}@if($meta) <span class="ms-1 text-xs font-normal text-muted">&middot; {{ $meta }}</span>@endif</span>
    </button>
    <div x-show="open" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="px-4 py-2 text-sm">{{ $slot }}</div>
</div>
