@props(['groups'])
{{-- Desktop: a click-to-open band under the header with one column per group the person has. --}}
@php($narrow = ['1' => 'max-w-xs', '2' => 'max-w-2xl', '3' => 'max-w-5xl'][(string) count($groups)] ?? 'max-w-5xl')
<div x-data="{ open: false }" x-on:keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }" x-on:click.outside="open = false">
    <button type="button" x-ref="trigger" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="manage-panel" aria-haspopup="true"
            class="flex cursor-pointer items-center gap-1 rounded-sm px-3 py-2 text-sm whitespace-nowrap hover:bg-white/15" :class="open && 'bg-white/15 font-bold'">
        <x-ui.icon name="th-large" /> {{ __('ui.manage.title') }} <x-ui.icon name="angle-down" />
    </button>
    <div id="manage-panel" x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute inset-x-0 top-full z-40 border-b border-line bg-surface text-ink shadow-popover">
        <div class="container-page py-5">
            <div class="{{ $narrow }} grid gap-6 {{ count($groups) === 3 ? 'md:grid-cols-3' : (count($groups) === 2 ? 'md:grid-cols-2' : '') }}">
                @foreach($groups as $group => $items)
                    <section aria-labelledby="manage-h-{{ $group }}">
                        <h2 id="manage-h-{{ $group }}" class="mb-2 text-xs font-bold uppercase text-muted">{{ __('ui.manage.group_'.$group) }}</h2>
                        <ul class="space-y-0.5">
                            @foreach($items as $item)
                                <li><a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif class="flex items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-surface-alt {{ $item['active'] ? 'font-bold text-brand' : 'text-ink' }}">
                                    <span class="flex items-center gap-2"><x-ui.icon :name="$item['icon']" class="text-muted" /> {{ $item['label'] }}</span>
                                    @if($item['count'] > 0)<x-ui.badge variant="info">{{ $item['count'] }}</x-ui.badge>@endif
                                </a></li>
                            @endforeach
                        </ul>
                        <a href="{{ route('manage', $group) }}" class="mt-2 inline-flex items-center gap-1 px-2 text-sm font-bold text-link hover:underline">{{ __('ui.manage.see_all') }} <x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</div>
