{{-- A list of one-line items (bullets). Needs $name (field name without []), $label, $items. --}}
<div x-data="listEditor({ items: @js(array_values((array) $items)) })" class="space-y-2">
    <p class="text-sm font-bold text-ink">{{ $label }}</p>
    <p class="text-xs text-muted">{{ __('ui.ann.list_hint') }}</p>
    <template x-for="(item, i) in items" :key="i">
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" name="{{ $name }}[]" x-model="items[i]" maxlength="300" aria-label="{{ $label }}" x-on:paste="paste($event, i)" class="h-10 min-w-56 flex-1 rounded-sm border border-line bg-surface px-3 text-sm text-ink" :aria-label="@js($label).concat(' ', i + 1)">
            <button type="button" class="cursor-pointer rounded-sm border border-line px-2 py-1 text-sm hover:bg-surface-2" x-on:click="move(i, -1)" :disabled="i === 0" aria-label="{{ __('ui.ann.move_up') }}">↑</button>
            <button type="button" class="cursor-pointer rounded-sm border border-line px-2 py-1 text-sm hover:bg-surface-2" x-on:click="move(i, 1)" :disabled="i === items.length - 1" aria-label="{{ __('ui.ann.move_down') }}">↓</button>
            <button type="button" class="cursor-pointer rounded-sm px-2 py-1 text-sm text-danger-text hover:bg-danger-bg" x-on:click="items.splice(i, 1)">{{ __('ui.sessions.remove_day') }}</button>
        </div>
    </template>
    <x-ui.button type="button" variant="outline" size="sm" icon="plus" x-on:click="items.push('')">{{ __('ui.ann.add_item') }}</x-ui.button>
</div>
