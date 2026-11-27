@extends('themes.summit.layouts.base')
@section('title', $title)
@php
    $limit = (int) $attempt->questions_limit;
    $isLast = $limit > 0 && $q_number >= $limit;
    $shown = $question->options->map(fn ($o) => ['id' => $o->id, 'title' => $o->title]);   // never send is_correct to the browser
@endphp
@section('body')
<header class="bg-header text-white"><div class="container-page flex h-14 items-center justify-between gap-3"><h1 class="truncate text-lg font-bold">{{ $quiz->title }}</h1>
    @if($secondsLeft !== null)
        @include('themes.summit.partials.quiz-clock', ['secondsLeft' => $secondsLeft, 'limitSeconds' => $limitSeconds])
    @endif</div></header>
<main id="main" class="container-page max-w-3xl py-8"
      x-data="{ answer: {{ $question->type === 'checkbox' ? '[]' : "''" }}, busy: false, error: null, fb: null, nextUrl: null,
        picked(id) { return Array.isArray(this.answer) ? this.answer.map(String).includes(String(id)) : String(this.answer) === String(id); },
        async submit() { if (this.fb) { location.href = this.nextUrl; return; } this.busy = true; this.error = null;
            const r = await fetch('{{ route('quiz_attempt_url', $quiz->id) }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body: JSON.stringify({ questions: { '{{ $question->id }}': this.answer } }), credentials: 'same-origin' });
            if (r.ok) { const d = await r.json(); if (d.feedback) { this.fb = d.feedback; this.nextUrl = d.quiz_url; this.busy = false; } else { location.href = d.quiz_url; } } else { this.error = @js(__('ui.quiz.answer_needed')); this.busy = false; } } }">
    <p class="mb-2 text-sm text-muted">{{ __('ui.quiz.question_n', ['n' => $q_number, 'total' => $limit ?: $q_number]) }}</p>
    <x-ui.progress :value="$limit ? (int) floor(($q_number - 1) * 100 / $limit) : 0" :show-value="false" class="mb-6" />
    <form x-on:submit.prevent="submit" class="space-y-5">
        <fieldset class="space-y-4">
            <legend class="text-2xl font-bold text-heading">{!! nl2br(e($question->title)) !!}</legend>
            @if($question->image_id)<img src="{{ $question->image_url->original }}" alt="" class="max-h-72 rounded-md">@endif
            @if(in_array($question->type, ['radio', 'checkbox']))
                <div class="space-y-2">
                    @foreach($shown as $option)
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line bg-surface p-3 hover:bg-surface-2 has-[:checked]:border-brand"
                               :style="fb ? (fb.correct_ids.includes({{ $option['id'] }}) ? 'border-color:var(--success,#1a7f4b);background:var(--success-bg,#e6f6ec)' : (picked({{ $option['id'] }}) ? 'border-color:var(--danger,#c0392b);background:var(--danger-bg,#fdecea)' : 'opacity:.6')) : ''">
                            <input type="{{ $question->type }}" value="{{ $option['id'] }}" class="size-4" :disabled="!!fb" @if($question->type === 'radio') name="answer" x-model="answer" @else x-model="answer" @endif>
                            <span>{{ $option['title'] }}</span>
                        </label>
                    @endforeach
                </div>
            @elseif($question->type === 'textarea')
                <x-ui.textarea rows="5" x-model="answer" aria-label="{{ __('ui.quiz.your_answer') }}" />
            @else
                <x-ui.input x-model="answer" aria-label="{{ __('ui.quiz.your_answer') }}" />
            @endif
        </fieldset>
        <p x-show="error" x-cloak class="text-sm font-bold text-danger-text" role="alert" x-text="error"></p>
        <div x-show="fb" x-cloak role="status" class="rounded-md border px-4 py-3 text-sm font-bold" :style="fb && fb.correct ? 'border-color:var(--success,#1a7f4b);color:var(--success-text,#14633a)' : 'border-color:var(--danger,#c0392b);color:var(--danger-text,#a32d22)'"><span x-show="fb && fb.correct">{{ __('ui.quiz.fb_right') }}</span><span x-show="fb && !fb.correct">{{ __('ui.quiz.fb_wrong') }}</span></div>
        <x-ui.button type="submit" x-bind:disabled="busy">{{ $isLast ? __('ui.quiz.finish') : __('ui.quiz.next') }}</x-ui.button>
    </form>
</main>
@endsection
