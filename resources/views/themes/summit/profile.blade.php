@extends('themes.summit.layouts.app')
@section('title', $user->name)
@php($courses = $user->isInstructor() ? $user->courses()->where('status', 1)->with('media', 'author')->get() : collect())
@section('content')
<div class="container-page max-w-4xl space-y-6 py-8">
    <div class="flex items-center gap-4"><x-ui.avatar :name="$user->name" size="lg" /><div><h1 class="text-3xl font-bold text-heading">{{ $user->name }}</h1><p class="text-muted">{{ $user->job_title }}</p></div></div>
    @if($user->about_me)<div class="prose-lite text-sm">{!! clean_html($user->about_me) !!}</div>@endif
    @if($courses->isNotEmpty())
        <section><h2 class="mb-3 text-xl font-bold text-heading">{{ __('ui.course.instructors') }}</h2><div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($courses as $course)<x-ui.course-card :course="$course" />@endforeach</div></section>
    @endif
</div>
@endsection
