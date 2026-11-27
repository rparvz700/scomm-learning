@extends('themes.summit.layouts.app')
@php($editing = $question->exists)
@section('title', $editing ? __('ui.qbank.edit_question') : __('ui.qbank.create_question'))
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.qbank.questions_title') => route('sessions.questions'), ($editing ? __('ui.common.edit') : __('ui.qbank.create')) => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $editing ? __('ui.qbank.edit_question') : __('ui.qbank.create_question') }}</h1>
    <x-ui.card :padding="false">
        <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="{{ $editing ? 'edit' : 'plus-circle' }}" /> {{ __('ui.qbank.question_info') }}</div>
        <form method="post" action="{{ $editing ? route('sessions.questions.update', $question->id) : route('sessions.questions.store') }}" class="space-y-4 p-4">
            @csrf @if($editing) @method('PUT') @endif
            <x-ui.field name="focus" :label="__('ui.qbank.col_category')" :hint="__('ui.sessions.q_focus_hint')">
                <x-ui.select name="focus">
                    <option value="">{{ __('ui.qbank.any_session') }}</option>
                    @foreach(array_unique(array_filter(array_merge($focuses, [$question->focus]))) as $f)<option value="{{ $f }}" @selected(old('focus', $question->focus) === $f)>{{ $f }}</option>@endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field name="question" :label="__('ui.qbank.col_question')" required>
                <x-ui.textarea name="question" rows="3" required :placeholder="__('ui.qbank.question_placeholder')">{{ old('question', $question->question) }}</x-ui.textarea>
            </x-ui.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="kpi_id" :label="__('ui.qbank.col_kpi')" required>
                    <x-ui.select name="kpi_id" required>
                        <option value="">{{ __('ui.qbank.select_kpi') }}</option>
                        @foreach($kpis as $kpi)<option value="{{ $kpi->id }}" @selected((int) old('kpi_id', $question->kpi_id) === $kpi->id)>{{ $kpi->name }} ({{ (float) $kpi->weight }}%)</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field name="audience" :label="__('ui.qbank.col_for_whom')" required>
                    <x-ui.select name="audience" required>
                        <option value="participant" @selected(old('audience', $question->audience) === 'participant')>{{ __('ui.qbank.trainee') }}</option>
                        <option value="manager" @selected(old('audience', $question->audience) === 'manager')>{{ __('ui.qbank.supervisor') }}</option>
                    </x-ui.select>
                </x-ui.field>
            </div>
            @if($editing && $question->answers_count)<p class="text-sm text-muted">{{ trans_choice('ui.sessions.answers_n', $question->answers_count, ['count' => $question->answers_count]) }}</p>@endif
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" icon="save">{{ $editing ? __('ui.qbank.update_question') : __('ui.qbank.create_question') }}</x-ui.button>
                <x-ui.button :href="route('sessions.questions')" variant="outline" icon="times">{{ __('ui.common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
