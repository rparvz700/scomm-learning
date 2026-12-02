@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
@php
    $isTeam = $audience === 'manager';
    $labels = [1 => 'scale_1', 2 => 'scale_2', 3 => 'scale_3', 4 => 'scale_4', 5 => 'scale_5'];
    $answers = $submission?->isDone() ? $submission->answers()->pluck('answer', 'question_id') : collect();
    $messages = ['upcoming' => 'survey_err_upcoming', 'closed' => 'survey_err_closed'];
@endphp
<div class="container-page max-w-3xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.my_learning') => route('enrolled_courses', ['tab' => 'surveys']), $session->title => null]" />
    <div>
        <h1 class="text-2xl font-bold text-heading">{{ $isTeam ? __('ui.sessions.team_survey_title') : __('ui.sessions.survey_title') }}</h1>
        <p class="text-sm text-muted">{{ $session->title }} · {{ $session->starts_at?->translatedFormat('j M Y') }}</p>
    </div>

    @if($isTeam)
        @if($teamRows->isNotEmpty())
            @php($submittedCount = $teamRows->where('state', '!=', 'pending')->count())
            <x-ui.card class="space-y-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-bold text-heading">{{ __('ui.sessions.team_members') }}</p>
                    <x-ui.badge :variant="$submittedCount === $teamRows->count() ? 'success' : 'info'">{{ __('ui.sessions.team_progress', ['done' => $submittedCount, 'total' => $teamRows->count()]) }}</x-ui.badge>
                </div>
                <ul class="divide-y divide-line-2">
                    @foreach($teamRows as $row)
                        <li class="py-2">
                            <details class="group">
                                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 {{ $row['state'] === 'done' ? '' : 'cursor-default' }}">
                                    <span class="font-bold text-ink">{{ $row['user']->name }}</span>
                                    <span class="flex items-center gap-2">
                                        @if($row['state'] === 'done')<span class="text-xs font-bold text-muted">{{ number_format((float) $row['index'], 2) }}/5</span>@endif
                                        <x-ui.badge :variant="['done' => 'success', 'not_attended' => 'neutral', 'pending' => 'warning'][$row['state']]">{{ __('ui.sessions.team_state_'.$row['state']) }}</x-ui.badge>
                                        @if($row['state'] === 'done')<span class="text-xs font-bold text-link">{{ __('ui.sessions.team_see_answers') }}</span>@endif
                                    </span>
                                </summary>
                                @if($row['state'] === 'done')
                                    <table class="table-ui mt-2 text-xs"><thead><tr><th scope="col">{{ __('ui.sessions.sv_col_question') }}</th><th scope="col">KPI</th><th scope="col">{{ __('ui.sessions.sv_col_score') }}</th></tr></thead><tbody>
                                    @foreach($row['answers'] as $questionId => $score)
                                        @php($q = $teamQuestions->get($questionId))
                                        @continue(! $q)
                                        <tr><td>{{ $q->question }}</td><td>{{ $q->kpi?->name }}</td><td class="font-bold">{{ $score }}/5</td></tr>
                                    @endforeach
                                    </tbody></table>
                                @endif
                            </details>
                        </li>
                    @endforeach
                </ul>
                <p class="text-xs text-muted">{{ __('ui.sessions.team_survey_hint') }}</p>
            </x-ui.card>
        @else
            <x-ui.card class="space-y-1 text-sm"><p class="font-bold text-heading">{{ __('ui.sessions.team_members') }}</p><p class="text-xs text-muted">{{ __('ui.sessions.team_survey_hint') }}</p></x-ui.card>
        @endif
    @endif

    @if($state === 'not_attended')
        <x-ui.alert type="info">{{ __('ui.sessions.survey_not_attended_done') }}</x-ui.alert>
    @elseif($state === 'done')
        <x-ui.alert type="success">{{ __('ui.sessions.survey_done', ['date' => $submission->submitted_at?->translatedFormat('j M Y')]) }}</x-ui.alert>
        @if($submission->average_index !== null)<p class="text-sm text-muted">{{ __('ui.sessions.survey_your_index', ['index' => number_format($submission->average_index, 2)]) }}</p>@endif
    @elseif(isset($messages[$state]))
        <x-ui.alert type="warning">{{ __('ui.sessions.'.$messages[$state]) }}</x-ui.alert>
    @endif

    @if($questions->isEmpty())
        <x-ui.card><x-ui.empty-state icon="clipboard-check" :title="__('ui.sessions.survey_err_no_questions')" /></x-ui.card>
    @elseif(in_array($state, ['open', 'done']))
        @error('survey')<x-ui.alert type="danger">{{ $message }}</x-ui.alert>@enderror
        <form method="post" action="{{ $action }}" class="space-y-6" id="survey-form">
            @csrf
            @foreach($questions as $kpi => $group)
                <x-ui.card class="space-y-5">
                    <h2 class="text-sm font-bold uppercase text-muted">{{ $kpi }}</h2>
                    @foreach($group as $question)
                        <fieldset class="space-y-2" @disabled($state === 'done')>
                            <legend class="text-sm font-bold text-ink">{{ $question->question }}</legend>
                            <div class="grid grid-cols-5 gap-2">
                                @foreach($labels as $value => $key)
                                    @php($checked = $state === 'done' ? (string) $answers->get($question->id) === (string) $value : (string) old('answers.'.$question->id) === (string) $value)
                                    <label class="cursor-pointer text-center">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $value }}" class="peer sr-only" @checked($checked) @disabled($state === 'done')>
                                        <span class="block rounded-sm border border-line px-1 py-2 text-sm font-bold text-ink peer-checked:border-brand peer-checked:bg-brand peer-checked:text-on-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">{{ $value }}<span class="mt-0.5 hidden text-[11px] font-normal sm:block">{{ __('ui.sessions.'.$key) }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </x-ui.card>
            @endforeach

            <x-ui.card class="space-y-2">
                <label for="open_text" class="text-sm font-bold text-ink">{{ __('ui.sessions.survey_comment') }}</label>
                <textarea name="open_text" id="open_text" rows="3" maxlength="2000" @disabled($state === 'done') class="block w-full rounded-sm border border-line bg-surface px-3 py-2 text-sm text-ink">{{ $state === 'done' ? $submission->open_text : old('open_text') }}</textarea>
            </x-ui.card>

            @if($state === 'open')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button type="submit">{{ __('ui.sessions.survey_send') }}</x-ui.button>
                    @unless($isTeam)
                        <button type="submit" name="not_attended" value="1" formnovalidate class="cursor-pointer text-sm text-muted hover:underline" onclick="return confirm(@js(__('ui.sessions.survey_not_attended_confirm')))">{{ __('ui.sessions.survey_not_attended') }}</button>
                    @endunless
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
