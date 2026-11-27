@props(['align' => 'right', 'width' => 'w-64'])
<div x-data="dropdown" x-on:keydown.escape="close" x-on:click.outside="close" class="relative">
    <div x-on:click="toggle" x-effect="const b = $el.querySelector('button'); if (b) { b.setAttribute('aria-haspopup', 'true'); b.setAttribute('aria-expanded', open ? 'true' : 'false') }">{{ $trigger }}</div>
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute z-40 mt-2 {{ $width }} rounded-md border border-line bg-surface text-ink shadow-popover {{ $align === 'right' ? 'end-0' : 'start-0' }}">
        {{ $slot }}
    </div>
</div>
