@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.review'))
@php
    $answers = $attempt->answers()->with('question', 'question.options')->get();
    $passing = (int) $attempt->quiz->option('passing_score');
@endphp
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.quiz_attempts') => route('courses_has_quiz'), $attempt->quiz->title => route('quiz_attempts', $attempt->quiz_id), __('ui.inst.review') => null]" />
    <div class="flex flex-wrap items-center gap-3"><x-ui.avatar :name="($attempt->user?->name ?? __('ui.common.deleted_user'))" size="lg" /><div><h1 class="text-2xl font-bold text-heading">{{ ($attempt->user?->name ?? __('ui.common.deleted_user')) }}</h1><p class="text-xs text-muted">{{ $attempt->created_at->diffForHumans() }} · {{ $attempt->course->title }}</p></div></div>
    <dl class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
        @foreach([[__('ui.quiz.total_questions'), $attempt->questions_limit], [__('ui.quiz.answered'), $attempt->total_answered], [__('ui.inst.score'), $attempt->earned_scores.' / '.$attempt->total_scores.' ('.$attempt->earned_percent.'%)'], [__('ui.quiz.pass_mark_label'), $passing.'%']] as [$l, $v])
            <div class="rounded-md border border-line bg-surface p-3"><dt class="text-xs text-muted">{{ $l }}</dt><dd class="font-bold">{{ $v }}</dd></div>
        @endforeach
    </dl>
    <form method="POST" action="" class="space-y-4">@csrf
        @if($answers->isEmpty())<x-ui.card><x-ui.empty-state icon="clipboard-list" :title="__('ui.inst.no_answers')" /></x-ui.card>@else
            <p class="text-sm text-muted">{{ __('ui.inst.review_hint') }}</p>
            <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.quiz.quiz') }}</th><th scope="col">{{ __('ui.inst.given_answer') }}</th><th scope="col">{{ __('ui.inst.max_score') }}</th><th scope="col">{{ __('ui.inst.review_score') }}</th><th scope="col">{{ __('ui.quiz.correct') }}</th></tr></thead><tbody>
            @foreach($answers as $answer)
                @php($type = $answer->question->type)
                @php($titles = $answer->question->options->pluck('title', 'id'))
                <tr><td>{{ $answer->question->title }}<br><span class="text-xs text-muted">{{ $type }}</span></td>
                    <td class="text-sm">@if(in_array($type, ['text', 'textarea'])){!! nl2br(e($answer->answer)) !!}@elseif($type === 'radio'){{ $titles[$answer->answer] ?? '' }}@else{{ collect((array) json_decode($answer->answer, true))->map(fn ($id) => $titles[$id] ?? '')->filter()->implode(', ') }}@endif</td>
                    <td>{{ $answer->q_score }}</td>
                    <td class="w-28"><x-ui.input :name="'answers['.$answer->id.'][review_score]'" :value="$answer->r_score" aria-label="{{ __('ui.inst.review_score') }}" /></td>
                    <td><x-ui.checkbox :name="'answers['.$answer->id.'][is_correct]'" value="1" :checked="(bool) $answer->is_correct" :label="__('ui.quiz.correct')" /></td></tr>
            @endforeach</tbody></table></div>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if($answers->isNotEmpty())<x-ui.button type="submit" name="review_btn" value="review" icon="save">{{ __('ui.inst.save_review') }}</x-ui.button>@endif
            <x-ui.button type="submit" name="review_btn" value="delete" variant="danger" icon="trash" onclick="return confirm('{{ __('ui.outline.confirm_delete') }}')">{{ __('ui.inst.delete_attempt') }}</x-ui.button>
        </div>
    </form>
</div>
@endsection
