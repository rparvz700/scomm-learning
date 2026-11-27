@props(['default', 'tabs' => []])
{{-- usage: <x-ui.tabs default="a" :tabs="['a' => 'First', 'b' => 'Second']"> <x-ui.tab-panel name="a">..</x-ui.tab-panel> ... --}}
<div x-data="tabs('{{ $default }}')" {{ $attributes }}>
    <div class="flex gap-6 overflow-x-auto border-b border-line" role="tablist">
        @foreach($tabs as $key => $label)
            <button type="button" role="tab" x-on:click="select('{{ $key }}')" :aria-selected="tab === '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-heading text-heading' : 'border-transparent text-ink-2 hover:text-ink'"
                    class="-mb-px cursor-pointer border-b-[3px] transition-colors duration-200 py-3 text-sm font-bold whitespace-nowrap">{{ $label }}</button>
        @endforeach
    </div>
    <div class="pt-4">{{ $slot }}</div>
</div>
