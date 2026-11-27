@extends('themes.summit.layouts.app')
@section('title', __('ui.qbank.questions_title'))
@section('content')
<div class="container-page max-w-6xl space-y-4 py-6">
    @include('themes.summit.sessions._bank-head', ['title' => __('ui.qbank.questions_title'), 'current' => 'questions', 'create' => route('sessions.questions.create'), 'createLabel' => __('ui.qbank.create_question')])
    <p class="text-sm text-muted">{{ __('ui.sessions.questions_intro') }}</p>

    <div data-live-table class="space-y-4">
        <x-ui.table-search :total="$questions->total()" />
        <x-ui.card :padding="false">
            <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="question-circle" /> {{ __('ui.qbank.all_questions') }}</div>
            <div class="overflow-x-auto"><table class="table-ui !rounded-none !border-0">
                <thead><tr>
                    <th scope="col" class="w-[20%]">{{ __('ui.qbank.col_category') }}</th>
                    <th scope="col" class="w-[35%]">{{ __('ui.qbank.col_question') }}</th>
                    <th scope="col" class="w-[15%]">{{ __('ui.qbank.col_kpi') }}</th>
                    <th scope="col" class="w-[15%]">{{ __('ui.qbank.col_for_whom') }}</th>
                    <th scope="col" class="w-[15%] text-end">{{ __('ui.qbank.col_actions') }}</th>
                </tr></thead>
                <tbody>
                @forelse($questions as $q)
                    <tr>
                        <td><x-ui.badge variant="info">{{ $q->focus ?: __('ui.qbank.any_session') }}</x-ui.badge></td>
                        <td>{{ $q->question }}@if($q->answers_count)<span class="block text-xs text-muted">{{ trans_choice('ui.sessions.answers_n', $q->answers_count, ['count' => $q->answers_count]) }}</span>@endif</td>
                        <td><x-ui.badge>{{ $q->kpi?->name }}</x-ui.badge>@if($q->kpi)<small class="block text-xs text-muted">{{ __('ui.qbank.weight') }}: {{ (float) $q->kpi->weight }}%</small>@endif</td>
                        <td>@if($q->audience === 'participant')<x-ui.badge variant="success" icon="user-graduate">{{ __('ui.qbank.trainee') }}</x-ui.badge>@else<x-ui.badge variant="warning" icon="user-tie">{{ __('ui.qbank.supervisor') }}</x-ui.badge>@endif</td>
                        <td class="whitespace-nowrap text-end">
                            <span class="inline-flex gap-1">
                                <x-ui.button :href="route('sessions.questions.edit', $q->id)" variant="outline" size="sm" icon="edit" :aria-label="__('ui.common.edit')" />
                                <form method="post" action="{{ route('sessions.questions.destroy', $q->id) }}" onsubmit="return confirm(@js(__('ui.sessions.remove_confirm_item')))">@csrf @method('DELETE')<x-ui.button type="submit" variant="outline" size="sm" icon="trash" :aria-label="__('ui.qbank.delete')" /></form>
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-ui.empty-state icon="question-circle" :title="request('q') ? __('ui.table.empty_search') : __('ui.sessions.questions_none')" /></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-ui.card>
        {{ $questions->links() }}
    </div>
</div>
@endsection
