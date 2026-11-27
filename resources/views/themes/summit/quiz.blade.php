@extends('themes.summit.layouts.app')
@section('title', $title)
@php
    $attempt = $isEnrolled ? $auth_user->get_attempt($quiz->id) : null;
    $maxAttempts = max(1, (int) $quiz->option('max_attempts', 1));
    $used = $isEnrolled ? \App\Models\Attempt::where('user_id', $auth_user->id)->where('quiz_id', $quiz->id)->count() : 0;
    $passing = (int) $quiz->option('passing_score');
@endphp
@section('content')
<div class="container-page max-w-3xl space-y-6 py-6" x-data="{ busy: false, async start() { this.busy = true; const r = await fetch('{{ route('start_quiz') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body: JSON.stringify({ quiz_id: {{ $quiz->id }} }), credentials: 'same-origin' }); const j = await r.json(); if (j.quiz_url) location.href = j.quiz_url; else this.busy = false; } }">
    <nav class="text-sm"><a href="{{ route('course', $course->slug) }}" class="text-link"><x-ui.icon name="angle-left" class="rtl:rotate-180" /> {{ $course->title }}</a></nav>
    <h1 class="text-3xl font-bold text-heading">{{ $title }}</h1>

    @unless($isEnrolled)
        <x-ui.alert type="info">{{ __('ui.course.locked') }} <a class="font-bold underline" href="{{ route('course', $course->slug) }}">{{ __('ui.course.enroll') }}</a></x-ui.alert>
    @else
        @if(! $attempt || $attempt->status !== 'finished')
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.quiz.instructions') }}</h2>
                <ul class="space-y-1 text-sm">
                    <li><x-ui.icon name="clock" /> {{ __('ui.quiz.duration', ['n' => (int) $quiz->option('time_limit')]) }}</li>
                    <li><x-ui.icon name="list-ol" /> {{ __('ui.quiz.questions', ['n' => (int) $quiz->option('questions_limit')]) }}</li>
                    <li><x-ui.icon name="check-circle" /> {{ __('ui.quiz.pass_mark', ['n' => $passing]) }}</li>
                </ul>
                <p class="text-sm text-muted">{{ __('ui.quiz.no_skip') }}</p>
            </x-ui.card>
        @endif

        @if(! $attempt)
            <x-ui.button type="button" x-on:click="start" x-bind:disabled="busy" icon="play">{{ __('ui.quiz.start') }}</x-ui.button>
        @elseif($attempt->status === 'started')
            <x-ui.alert type="warning">{{ __('ui.quiz.in_progress') }}</x-ui.alert>
            <x-ui.button type="button" x-on:click="start" x-bind:disabled="busy" icon="play">{{ __('ui.quiz.continue') }}</x-ui.button>
        @elseif($attempt->status === 'in_review')
            <x-ui.alert type="info"><strong>{{ __('ui.quiz.in_review') }}</strong><br>{{ __('ui.quiz.in_review_text') }}</x-ui.alert>
        @elseif($attempt->status === 'finished')
            <x-ui.alert :type="$attempt->passed ? 'success' : 'warning'"><strong>{{ $attempt->passed ? __('ui.quiz.passed') : __('ui.quiz.failed') }}</strong>
                — {{ $attempt->earned_scores }} / {{ $attempt->total_scores }} ({{ $attempt->earned_percent }}%)</x-ui.alert>
            <dl class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
                @foreach([[__('ui.quiz.total_questions'), $attempt->questions_limit], [__('ui.quiz.answered'), $attempt->total_answered], [__('ui.quiz.pass_mark_label'), $passing.'%'], [__('ui.quiz.time_taken'), $attempt->ended_at ? sprintf('%d:%02d', intdiv($t = (int) abs($attempt->created_at->diffInSeconds($attempt->ended_at)), 60), $t % 60).' '.__('ui.quiz.min') : '—']] as [$label, $value])
                    <div class="rounded-md border border-line bg-surface p-3"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="text-xl font-bold">{{ $value }}</dd></div>
                @endforeach
            </dl>
            @php
                $nextItem = $quiz->getNextContent();
            @endphp
            <div class="flex flex-wrap items-center gap-3">
                @if($nextItem)
                    <x-ui.button :href="route('single_'.$nextItem->item_type, [$course->slug, $nextItem->id])" :variant="$attempt->passed || ! $quiz->quiz_gradable ? 'primary' : 'outline'" icon="arrow-right">{{ __('ui.quiz.go_on') }}</x-ui.button>
                    <div class="min-w-0 text-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-muted">{{ __('ui.quiz.next_lesson') }}</p>
                        <p class="truncate font-bold text-heading">{{ $nextItem->title }}</p>
                        <p class="text-xs text-muted"><x-ui.icon :name="['lecture' => 'play-circle', 'quiz' => 'question-circle', 'assignment' => 'tasks'][$nextItem->item_type] ?? 'file'" /> {{ __('ui.course.'.$nextItem->item_type) }}@if($nextItem->section) · {{ $nextItem->section->section_name }}@endif</p>
                    </div>
                @else
                    <x-ui.button :href="route('course', $course->slug)" variant="outline" icon="arrow-left">{{ __('ui.player.back_to_course') }}</x-ui.button>
                @endif
            </div>
            @if($used < $maxAttempts)
                <x-ui.button type="button" x-on:click="start" x-bind:disabled="busy" icon="redo">{{ __('ui.quiz.retake', ['n' => $maxAttempts - $used]) }}</x-ui.button>
            @endif
            @php
                $answers = $attempt->answers()->with('question', 'question.options')->get();
                $reveal = $attempt->revealsAnswers();   // the correct answers are only put on the page when the quiz allows it
            @endphp
            @if($answers->isNotEmpty())
                <section class="space-y-3"><h2 class="text-xl font-bold text-heading">{{ __('ui.quiz.your_answers') }}</h2>
                    @if(! $reveal && $attempt->status === 'finished' && $quiz->option('show_answers', 'never') === 'after_pass_or_last')<p class="text-sm text-muted">{{ __('ui.quiz.answers_later') }}</p>@endif
                    @foreach($answers as $answer)
                        @php
                            $type = $answer->question->type;
                            $titles = $answer->question->options->pluck('title', 'id');
                            $given = $type === 'checkbox' ? collect((array) json_decode($answer->answer, true))->map(fn ($id) => (string) $id)->all() : [(string) $answer->answer];
                            $choice = in_array($type, ['radio', 'checkbox']);
                        @endphp
                        <x-ui.card class="space-y-2 text-sm">
                            <p class="flex flex-wrap items-center gap-2"><strong>{{ $answer->question->title }}</strong>
                                @if($answer->is_correct)<x-ui.badge variant="success" icon="check">{{ __('ui.quiz.correct') }}</x-ui.badge>
                                @elseif($reveal && $choice)<x-ui.badge variant="danger" icon="times">{{ __('ui.quiz.incorrect') }}</x-ui.badge>@endif</p>
                            @if($reveal && $choice)
                                <ul class="space-y-1">
                                    @foreach($answer->question->options as $option)
                                        @php
                                            $picked = in_array((string) $option->id, $given, true);
                                        @endphp
                                        <li class="flex items-center gap-2 rounded-sm border px-3 py-1.5 {{ $option->is_correct ? 'border-success bg-success-bg text-success-text' : ($picked ? 'border-danger text-danger-text' : 'border-line text-muted') }}">
                                            <x-ui.icon :name="$option->is_correct ? 'check-circle' : ($picked ? 'times-circle' : 'circle')" />
                                            <span class="flex-1">{{ $option->title }}</span>
                                            @if($picked)<span class="text-xs font-bold">{{ __('ui.quiz.your_choice') }}</span>@endif
                                            @if($option->is_correct && ! $picked)<span class="text-xs font-bold">{{ __('ui.quiz.right_answer') }}</span>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif(in_array($type, ['text', 'textarea']))
                                <p class="text-muted">{!! nl2br(e($answer->answer)) !!}</p>
                            @elseif($type === 'radio')
                                <p class="text-muted">{{ $titles[$answer->answer] ?? '' }}</p>
                            @else
                                <p class="text-muted">{{ collect($given)->map(fn ($id) => $titles[$id] ?? '')->filter()->implode(', ') }}</p>
                            @endif
                        </x-ui.card>
                    @endforeach
                </section>
            @endif
        @endif
    @endunless
</div>
@endsection
