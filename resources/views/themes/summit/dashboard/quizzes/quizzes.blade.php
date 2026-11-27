@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.quiz_attempts'))
@php($quizzes = $course->quizzes()->with('attempts')->paginate(50))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.quiz_attempts') => route('courses_has_quiz'), $course->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $course->title }}</h1>
    <ul class="divide-y divide-line overflow-hidden rounded-md border border-line bg-surface">
        @forelse($quizzes as $quiz)<li class="flex items-center justify-between gap-3 px-4 py-3"><span><a class="font-bold text-link hover:underline" href="{{ route('quiz_attempts', $quiz->id) }}">{{ $quiz->title }}</a> <span class="text-xs text-muted">{{ $quiz->attempts->count() }} {{ __('ui.inst.attempts') }}</span></span></li>
        @empty<li class="px-4 py-3 text-muted">{{ __('ui.my.empty') }}</li>@endforelse
    </ul>
    {{ $quizzes->links() }}
</div>
@endsection
