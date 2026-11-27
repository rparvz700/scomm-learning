@extends('themes.summit.layouts.app')
@section('title', __('ui.qbank.kpis_title'))
@section('content')
<div class="container-page max-w-6xl space-y-4 py-6">
    @include('themes.summit.sessions._bank-head', ['title' => __('ui.qbank.kpis_title'), 'current' => 'kpis', 'create' => route('sessions.kpis.create'), 'createLabel' => __('ui.qbank.create_kpi')])

    <div data-live-table class="space-y-4">
        <x-ui.table-search :total="$kpis->total()" />
        <x-ui.card :padding="false">
            <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="chart-line" /> {{ __('ui.qbank.kpi_card') }}</div>
            <div class="overflow-x-auto"><table class="table-ui !rounded-none !border-0">
                <thead><tr>
                    <th scope="col" class="w-[30%]">{{ __('ui.qbank.col_name') }}</th>
                    <th scope="col" class="w-[45%]">{{ __('ui.qbank.col_description') }}</th>
                    <th scope="col" class="w-[10%]">{{ __('ui.qbank.weight') }}</th>
                    <th scope="col" class="w-[15%] text-end">{{ __('ui.qbank.col_actions') }}</th>
                </tr></thead>
                <tbody>
                @forelse($kpis as $kpi)
                    <tr>
                        <td class="font-bold">{{ $kpi->name }}<span class="block text-xs font-normal text-muted">{{ trans_choice('ui.sessions.questions_n', $kpi->questions_count, ['count' => $kpi->questions_count]) }}</span></td>
                        <td>{{ $kpi->description }}</td>
                        <td><x-ui.badge variant="info">{{ (float) $kpi->weight }}%</x-ui.badge></td>
                        <td class="whitespace-nowrap text-end">
                            <span class="inline-flex gap-1">
                                <x-ui.button :href="route('sessions.kpis.edit', $kpi->id)" variant="outline" size="sm" icon="edit" :aria-label="__('ui.common.edit')" />
                                <form method="post" action="{{ route('sessions.kpis.destroy', $kpi->id) }}" onsubmit="return confirm(@js(__('ui.sessions.remove_confirm_item')))">@csrf @method('DELETE')<x-ui.button type="submit" variant="outline" size="sm" icon="trash" :aria-label="__('ui.qbank.delete')" /></form>
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-ui.empty-state icon="chart-bar" :title="request('q') ? __('ui.table.empty_search') : __('ui.qbank.kpis_none')" /></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-ui.card>
        {{ $kpis->links() }}
    </div>
</div>
@endsection
