@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.reports'))
@section('content')
@php
    $label = fn ($key) => \Illuminate\Support\Facades\Lang::has('ui.sessions.rc_'.$key) ? __('ui.sessions.rc_'.$key) : $key;
    $query = array_filter($filters, fn ($v) => $v !== null);
    $maxMonth = max(1, max($report['months'] ?? [1]));
@endphp
<div class="container-page space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.sessions.reports') => null]" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.sessions.reports') }}</h1>
        @if($type !== 'overview')<x-ui.button :href="route('sessions.reports', ['type' => $type, 'format' => 'csv'] + $query)" variant="outline" size="sm" icon="download">{{ __('ui.sessions.export') }}</x-ui.button>@endif
    </div>

    <nav class="flex gap-1 overflow-x-auto border-b border-line" aria-label="{{ __('ui.sessions.reports') }}">
        @foreach($types as $t)
            <a href="{{ route('sessions.reports', ['type' => $t] + $query) }}" @class(['whitespace-nowrap border-b-2 px-4 py-2 text-sm font-bold', 'border-brand text-brand' => $type === $t, 'border-transparent text-muted hover:text-ink' => $type !== $t]) @if($type === $t) aria-current="page" @endif>{{ __('ui.sessions.rt_'.$t) }}</a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('sessions.reports', ['type' => $type]) }}" class="flex flex-wrap items-end gap-3 text-sm">
        <label class="font-bold">{{ __('ui.sessions.rf_year') }}<select name="year" class="mt-1 block h-10 rounded-sm border border-line bg-surface px-2 font-normal">@foreach($years as $y)<option value="{{ $y }}" @selected($filters['year'] === $y)>{{ $y }}</option>@endforeach</select></label>
        <label class="font-bold">{{ __('ui.sessions.rf_month') }}<select name="month" class="mt-1 block h-10 rounded-sm border border-line bg-surface px-2 font-normal"><option value="">{{ __('ui.sessions.rf_all') }}</option>@foreach(range(1, 12) as $m)<option value="{{ $m }}" @selected($filters['month'] === $m)>{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('F') }}</option>@endforeach</select></label>
        <label class="font-bold">{{ __('ui.sessions.f_focus') }}<select name="focus" class="mt-1 block h-10 rounded-sm border border-line bg-surface px-2 font-normal"><option value="">{{ __('ui.sessions.rf_all') }}</option>@foreach($focuses as $f)<option value="{{ $f }}" @selected($filters['focus'] === $f)>{{ $f }}</option>@endforeach</select></label>
        <label class="font-bold">{{ __('ui.sessions.col_company') }}<select name="company" class="mt-1 block h-10 rounded-sm border border-line bg-surface px-2 font-normal"><option value="">{{ __('ui.sessions.rf_all') }}</option>@foreach($companies as $c)<option value="{{ $c }}" @selected($filters['company'] === $c)>{{ strtoupper($c) }}</option>@endforeach</select></label>
        <x-ui.button type="submit" size="sm">{{ __('ui.sessions.rf_apply') }}</x-ui.button>
    </form>

    @if($report['tiles'])
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach($report['tiles'] as $tile)
                <x-ui.card class="space-y-1"><p class="text-xs text-muted">{{ $label($tile['label']) }}</p><p class="text-2xl font-bold text-heading">{{ $tile['value'] }}</p></x-ui.card>
            @endforeach
        </div>
    @endif

    @if($type === 'overview')
        <div class="grid gap-6 md:grid-cols-2">
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.ov_by_month') }}</h2>
                <div class="flex h-40 items-end gap-1.5" role="img" aria-label="{{ __('ui.sessions.ov_by_month') }}">
                    @foreach($report['months'] as $m => $n)
                        <div class="flex flex-1 flex-col items-center justify-end gap-1"><span class="text-[11px] text-muted">{{ $n ?: '' }}</span><span class="block w-full rounded-t-sm bg-brand" style="height: {{ $n ? max(4, (int) round($n * 100 / $maxMonth)) : 0 }}%"></span><span class="text-[11px] text-muted">{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('M') }}</span></div>
                    @endforeach
                </div>
            </x-ui.card>
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.ov_by_focus') }}</h2>
                @forelse($report['focus_index'] as $focus => $index)
                    <div><div class="flex justify-between text-xs"><span class="text-ink">{{ $focus }}</span><span class="font-bold text-heading">{{ number_format($index, 2) }} / 5</span></div><div class="h-1.5 overflow-hidden rounded-full bg-progress-track"><span class="block h-full bg-progress" style="width: {{ min(100, $index * 20) }}%"></span></div></div>
                @empty
                    <p class="text-sm text-muted">{{ __('ui.sessions.rf_empty') }}</p>
                @endforelse
            </x-ui.card>
        </div>
    @else
        <x-ui.card>
            <div data-live-table class="space-y-4">
    <x-ui.table-search :total="$rows?->total() ?? 0" />
            @if(empty($report['rows']))
                <x-ui.empty-state icon="chart-bar" :title="__('ui.sessions.rf_empty')" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b border-line text-xs uppercase text-muted">@foreach($report['columns'] as $col)<th scope="col" class="whitespace-nowrap py-2 pe-3">{{ $label($col) }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach($rows as $row)
                                <tr>@foreach($row as $i => $cell)<td class="py-2 pe-3 {{ $i === 0 ? 'text-ink' : 'text-muted' }}">{{ $cell ?? '—' }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($rows){{ $rows->links() }}@endif
            </div>
        </x-ui.card>
    @endif
</div>
@endsection
