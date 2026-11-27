<div class="space-y-6" wire:poll.15s="keepAlive" x-data="{ drag: null }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted" role="status" aria-live="polite">
            <span wire:loading>{{ __('ui.outline.saving') }}</span>
            <span wire:loading.remove>@if($savedAt)<x-ui.icon name="check" class="text-success-text" /> {{ __('ui.outline.saved_at', ['time' => $savedAt]) }}@endif</span>
            @if($notice) · {{ $notice }}@endif
        </p>
        @if(count($selected))
            <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface px-3 py-2 text-sm" role="group" aria-label="{{ __('ui.outline.bulk') }}">
                <strong>{{ trans_choice('ui.outline.selected', count($selected), ['count' => count($selected)]) }}</strong>
                <x-ui.button size="sm" variant="outline" wire:click="previewSelected(true)">{{ __('ui.outline.make_preview') }}</x-ui.button>
                <x-ui.button size="sm" variant="outline" wire:click="previewSelected(false)">{{ __('ui.outline.remove_preview') }}</x-ui.button>
                <x-ui.input wire:model="pattern" class="!h-8 w-40" aria-label="{{ __('ui.outline.pattern') }}" />
                <x-ui.button size="sm" variant="outline" wire:click="renameSelected">{{ __('ui.outline.rename') }}</x-ui.button>
                <x-ui.button size="sm" variant="danger" wire:click="deleteSelected" wire:confirm="{{ __('ui.outline.confirm_delete') }}">{{ __('ui.common.delete') }}</x-ui.button>
            </div>
        @endif
    </div>

    @foreach($sections as $section)
        <section class="rounded-md border border-line bg-surface" aria-labelledby="sec-{{ $section->id }}">
            <header class="flex items-center gap-2 border-b border-line bg-surface-2 px-3 py-2">
                <input id="sec-{{ $section->id }}" value="{{ $section->section_name }}" wire:change="renameSection({{ $section->id }}, $event.target.value)" aria-label="{{ __('ui.outline.section_name') }}"
                       class="min-w-0 flex-1 rounded-sm border border-transparent bg-transparent px-2 py-1 font-bold text-heading hover:border-line focus:border-line">
                <button type="button" wire:click="moveSection({{ $section->id }}, -1)" class="cursor-pointer rounded-sm p-1.5 hover:bg-surface" @disabled($loop->first) aria-label="{{ __('ui.outline.up') }}"><x-ui.icon name="arrow-up" /></button>
                <button type="button" wire:click="moveSection({{ $section->id }}, 1)" class="cursor-pointer rounded-sm p-1.5 hover:bg-surface" @disabled($loop->last) aria-label="{{ __('ui.outline.down') }}"><x-ui.icon name="arrow-down" /></button>
                <button type="button" wire:click="deleteSection({{ $section->id }})" wire:confirm="{{ __('ui.outline.confirm_delete_section') }}" class="cursor-pointer rounded-sm p-1.5 text-danger-text hover:bg-surface" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button>
            </header>

            <ul class="min-h-2 divide-y divide-line-2" x-on:dragover.prevent x-on:drop.prevent="if (drag) { $wire.placeItem(drag, {{ $section->id }}, 999999); drag = null }">
                @foreach($items->get($section->id, collect()) as $item)
                    @php($lockedName = $lockedBy[$item->id] ?? null)
                    <li class="flex items-center gap-2 px-3 py-1.5 {{ $lockedName ? 'bg-warning-bg' : '' }}" wire:key="item-{{ $item->id }}" draggable="{{ $lockedName ? 'false' : 'true' }}"
                        x-on:dragstart="drag = {{ $item->id }}; $event.dataTransfer.effectAllowed = 'move'" x-on:dragend="drag = null"
                        x-on:dragover.prevent x-on:drop.prevent.stop="if (drag) { $wire.placeItem(drag, {{ $section->id }}, {{ $loop->index }}); drag = null }">
                        <span class="cursor-grab text-muted" aria-hidden="true"><x-ui.icon name="grip-vertical" /></span>
                        <input type="checkbox" value="{{ $item->id }}" wire:model.live="selected" aria-label="{{ __('ui.outline.select') }}" class="size-4">
                        <x-ui.icon :name="['lecture' => 'play-circle', 'quiz' => 'question-circle', 'assignment' => 'tasks'][$item->item_type] ?? 'file'" class="text-muted" />
                        <input value="{{ $item->title }}" wire:change="renameItem({{ $item->id }}, $event.target.value)" x-on:focus="$wire.lock({{ $item->id }})" x-on:blur="$wire.unlock({{ $item->id }})" @disabled($lockedName) aria-label="{{ __('ui.outline.item_title') }}"
                               class="min-w-0 flex-1 rounded-sm border border-transparent bg-transparent px-2 py-1 text-sm hover:border-line focus:border-line">
                        @if($lockedName)<x-ui.badge variant="warning" icon="lock">{{ __('ui.outline.editing', ['name' => $lockedName]) }}</x-ui.badge>@endif
                        @if($item->is_preview)<x-ui.badge variant="info">{{ __('ui.course.preview') }}</x-ui.badge>@endif
                        <select wire:change="moveToSection({{ $item->id }}, $event.target.value)" aria-label="{{ __('ui.outline.move_to') }}" class="hidden max-w-40 rounded-sm border border-line bg-surface px-1 py-1 text-xs sm:block">
                            @foreach($sections as $s)<option value="{{ $s->id }}" @selected($s->id === $item->section_id)>{{ $s->section_name }}</option>@endforeach
                        </select>
                        <button type="button" wire:click="moveItem({{ $item->id }}, -1)" class="cursor-pointer rounded-sm p-1.5 hover:bg-surface-2" aria-label="{{ __('ui.outline.up') }}"><x-ui.icon name="arrow-up" /></button>
                        <button type="button" wire:click="moveItem({{ $item->id }}, 1)" class="cursor-pointer rounded-sm p-1.5 hover:bg-surface-2" aria-label="{{ __('ui.outline.down') }}"><x-ui.icon name="arrow-down" /></button>
                        @if($item->item_type === 'lecture')
                            <button type="button" wire:click="edit({{ $item->id }})" class="cursor-pointer rounded-sm p-1.5 text-link hover:bg-surface-2" aria-label="{{ __('ui.common.edit') }}"><x-ui.icon name="edit" /></button>
                        @elseif($item->item_type === 'assignment')
                            <button type="button" wire:click="edit({{ $item->id }})" class="cursor-pointer rounded-sm p-1.5 text-link hover:bg-surface-2" aria-label="{{ __('ui.common.edit') }}"><x-ui.icon name="edit" /></button>
                        @else
                            <a href="{{ route('studio.quiz', [$course->id, $item->id]) }}" class="rounded-sm p-1.5 text-link hover:bg-surface-2" aria-label="{{ __('ui.common.edit') }}"><x-ui.icon name="edit" /></a>
                        @endif
                        <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="{{ __('ui.outline.confirm_delete_item', ['title' => $item->title]) }}" wire:loading.attr="disabled" wire:target="deleteItem({{ $item->id }})" @disabled($lockedName)
                                class="cursor-pointer rounded-sm p-1.5 text-danger-text hover:bg-surface-2 disabled:cursor-not-allowed disabled:opacity-50" aria-label="{{ __('ui.outline.delete_item', ['title' => $item->title]) }}" title="{{ __('ui.common.delete') }}">
                            <span wire:loading.remove wire:target="deleteItem({{ $item->id }})"><x-ui.icon name="trash" /></span><span wire:loading wire:target="deleteItem({{ $item->id }})" class="ol-spin"><i class="la la-spinner" aria-hidden="true"></i></span>
                        </button>
                    </li>
                    @if($editing === $item->id)
                        <li class="space-y-3 bg-surface-2 px-4 py-3" wire:key="edit-{{ $item->id }}">
                            @if($item->item_type === 'lecture')<x-ui.field name="edit_video" :label="__('ui.outline.video_link')" :hint="__('ui.outline.video_hint')"><x-ui.input id="edit_video" wire:model="editVideo" placeholder="https://…" /></x-ui.field>@else<div class="grid gap-3 sm:grid-cols-2"><x-ui.field name="edit_total" :label="__('ui.inst.total_number')"><x-ui.input id="edit_total" type="number" min="0" wire:model="editTotal" /></x-ui.field><x-ui.field name="edit_pass" :label="__('ui.inst.pass_number')"><x-ui.input id="edit_pass" type="number" min="0" wire:model="editPass" /></x-ui.field></div>@endif
                            <x-ui.field name="edit_text" :label="__('ui.outline.lesson_text')"><x-ui.textarea id="edit_text" wire:model="editText" rows="8" /></x-ui.field>
                            @if($item->item_type === 'lecture')<x-ui.checkbox wire:model="editPreview" :label="__('ui.outline.free_preview')" />@endif
                            <div class="flex gap-2"><x-ui.button type="button" size="sm" wire:click="saveEdit">{{ __('ui.common.save') }}</x-ui.button><x-ui.button type="button" size="sm" variant="ghost" wire:click="closeEdit">{{ __('ui.common.cancel') }}</x-ui.button></div>
                        </li>
                    @endif
                @endforeach
            </ul>

            <form wire:submit.prevent="addItem({{ $section->id }})" class="flex flex-wrap items-center gap-2 border-t border-line px-3 py-2">
                <x-ui.input wire:model="quick.{{ $section->id }}" :placeholder="__('ui.outline.quick_add')" aria-label="{{ __('ui.outline.quick_add') }}" class="min-w-48 flex-1" />
                <x-ui.button type="submit" size="sm" wire:loading.attr="disabled" wire:target="addItem({{ $section->id }})"><span wire:loading.remove wire:target="addItem({{ $section->id }})"><x-ui.icon name="plus" /></span><span wire:loading wire:target="addItem({{ $section->id }})" class="ol-spin"><i class="la la-spinner" aria-hidden="true"></i></span>{{ __('ui.course.lecture') }}</x-ui.button>
                <x-ui.button type="button" wire:click="addItem({{ $section->id }}, 'quiz')" size="sm" variant="outline" wire:loading.attr="disabled" wire:target="addItem({{ $section->id }}, 'quiz')"><span wire:loading.remove wire:target="addItem({{ $section->id }}, 'quiz')"><x-ui.icon name="plus" /></span><span wire:loading wire:target="addItem({{ $section->id }}, 'quiz')" class="ol-spin"><i class="la la-spinner" aria-hidden="true"></i></span>{{ __('ui.course.quiz') }}</x-ui.button>
                <x-ui.button type="button" wire:click="addItem({{ $section->id }}, 'assignment')" size="sm" variant="outline" wire:loading.attr="disabled" wire:target="addItem({{ $section->id }}, 'assignment')"><span wire:loading.remove wire:target="addItem({{ $section->id }}, 'assignment')"><x-ui.icon name="plus" /></span><span wire:loading wire:target="addItem({{ $section->id }}, 'assignment')" class="ol-spin"><i class="la la-spinner" aria-hidden="true"></i></span>{{ __('ui.course.assignment') }}</x-ui.button>
            </form>
        </section>
    @endforeach

    <form wire:submit.prevent="addSection" class="flex gap-2">
        <x-ui.input wire:model="newSection" :placeholder="__('ui.outline.new_section')" aria-label="{{ __('ui.outline.new_section') }}" class="max-w-md" />
        <x-ui.button type="submit" icon="plus">{{ __('ui.outline.add_section') }}</x-ui.button>
    </form>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.outline.from_text') }}</h2>
            <p class="text-sm text-muted">{{ __('ui.outline.from_text_hint') }}</p>
            <x-ui.textarea wire:model="pasteText" rows="7" :placeholder="__('ui.outline.from_text_example')" aria-label="{{ __('ui.outline.from_text') }}" />
            <x-ui.button type="button" size="sm" variant="outline" wire:click="planText">{{ __('ui.studio.preview') }}</x-ui.button>
            @if($plan)
                <div class="space-y-2 rounded-md bg-surface-2 p-3 text-sm">
                    @foreach($plan as $block)<div><strong>{{ $block['section'] }}</strong><ul class="ms-4 list-disc">@foreach($block['items'] as $i)<li>{{ $i['title'] }} <span class="text-xs text-muted">({{ __('ui.course.'.$i['type']) }})</span></li>@endforeach</ul></div>@endforeach
                    <x-ui.button type="button" size="sm" wire:click="applyPlan">{{ __('ui.outline.create') }}</x-ui.button>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.outline.from_links') }}</h2>
            <p class="text-sm text-muted">{{ __('ui.outline.from_links_hint') }}</p>
            <x-ui.select wire:model="linkSection" aria-label="{{ __('ui.outline.into_section') }}"><option value="">{{ __('ui.outline.into_section') }}</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->section_name }}</option>@endforeach</x-ui.select>
            <x-ui.textarea wire:model="links" rows="5" placeholder="https://www.youtube.com/watch?v=…" aria-label="{{ __('ui.outline.from_links') }}" />
            <x-ui.button type="button" size="sm" variant="outline" wire:click="addLinks">{{ __('ui.outline.create') }}</x-ui.button>
        </x-ui.card>
    </div>
<style>
.ol-spin{display:inline-flex}
.ol-spin i{display:inline-block;animation:ol-turn .8s linear infinite}
@keyframes ol-turn{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.ol-spin i{animation-duration:2s}}
</style>
</div>
