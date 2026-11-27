@extends('themes.summit.layouts.app')
@section('title', $quiz->title)
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), $course->title => route('studio.outline', $course->id), $quiz->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $quiz->title }}</h1>
    @livewire('studio.quiz-builder', ['quizId' => $quiz->id])
</div>
@endsection
