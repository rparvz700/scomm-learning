@props(['placeholder' => null, 'total' => null, 'name' => 'q', 'pageName' => 'page', 'filters' => []])
{{-- filters: names of select filters placed in the slot; they are not repeated as hidden fields. --}}
{{-- Search box for a list table. A GET form: other filters in the address are kept, the page number starts again. resources/js/summit/table.js makes it fetch without a reload.
     A page with two searchable tables gives the second one its own name and page-name. --}}
<form method="GET" role="search" class="flex flex-wrap items-center gap-2" data-table-search>
    @foreach(request()->except(array_merge([$name, $pageName, 'format'], $filters)) as $key => $value)
        @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <label class="sr-only" for="table-{{ $name }}">{{ $placeholder ?? __('ui.table.search') }}</label>
    <x-ui.input type="search" :name="$name" id="table-{{ $name }}" :value="request($name)" :placeholder="$placeholder ?? __('ui.table.search')" class="max-w-xs" autocomplete="off" />
    {{ $slot }}
    <x-ui.button type="submit" size="sm" variant="outline" icon="search">{{ __('ui.table.search_button') }}</x-ui.button>
    @if(request($name) !== null && request($name) !== '')<a href="{{ request()->fullUrlWithoutQuery(array_merge([$name, $pageName], $filters)) }}" class="text-sm font-bold text-link hover:underline">{{ __('ui.table.clear') }}</a>@endif
    @if($total !== null)<span class="text-sm text-muted" aria-live="polite">{{ trans_choice('ui.table.results', $total, ['count' => number_format($total)]) }}</span>@endif
</form>
