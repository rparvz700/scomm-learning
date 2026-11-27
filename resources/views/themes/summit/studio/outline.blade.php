@extends('themes.summit.layouts.app')
@section('title', __('ui.outline.title'))
@section('content')
<div class="container-page space-y-4 py-6">
    @include('themes.summit.dashboard.courses._nav')
    <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-3xl font-bold text-heading">{{ __('ui.outline.title') }}</h1>\n        <div class="flex gap-2"><x-ui.button :href="route('studio.export', $course->id)" variant="outline" size="sm" icon="download">{{ __('ui.studio.export') }}</x-ui.button><x-ui.button :href="route('studio.course', $course->id)" variant="outline" size="sm" icon="cog">{{ __('ui.studio.hub') }}</x-ui.button></div></div>
    @livewire('studio.outline', ['courseId' => $course->id])
</div>
@endsection
