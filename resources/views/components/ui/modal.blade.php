@props(['name', 'title', 'maxWidth' => 'max-w-lg'])
<div x-data="{ open: false }" x-on:open-modal-{{ $name }}.window="open = true" x-on:close-modal-{{ $name }}.window="open = false"
     x-on:keydown.escape.window="open = false" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-title">
    <div class="dialog-backdrop absolute inset-0" x-on:click="open = false"></div>
    <div x-show="open" x-trap.noscroll="open" class="dialog-panel relative w-full {{ $maxWidth }} rounded-md border border-line bg-surface shadow-popover">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h2 id="modal-{{ $name }}-title" class="text-lg font-bold text-ink">{{ $title }}</h2>
            <button type="button" class="cursor-pointer text-muted hover:text-ink" x-on:click="open = false" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" class="text-xl" /></button>
        </div>
        <div class="p-4">{{ $slot }}</div>
        @isset($footer)<div class="flex justify-end gap-2 border-t border-line px-4 py-3">{{ $footer }}</div>@endisset
    </div>
</div>
