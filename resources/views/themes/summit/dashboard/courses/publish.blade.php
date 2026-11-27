@extends('themes.summit.layouts.app')
@section('title', __('ui.studio.publish'))
@php($canPublish = auth()->user()->isAdmin() || get_option('lms_settings.instructor_can_publish_course'))
@section('content')
<div class="container-page max-w-3xl space-y-6 py-6">
    @include('themes.summit.dashboard.courses._nav')
    <x-ui.card class="space-y-4 text-center">
        <x-ui.badge :variant="['0' => 'neutral', '1' => 'success', '2' => 'warning'][(string) $course->status] ?? 'neutral'">{{ __('ui.studio.status_'.(int) $course->status) }}</x-ui.badge>
        <p class="text-sm text-muted">{{ __('ui.inst.publish_text_'.(int) $course->status) }}</p>
        <form method="POST" action="">@csrf
            @if((int) $course->status === 1)<x-ui.button type="submit" name="publish_btn" value="unpublish" variant="outline">{{ __('ui.inst.unpublish') }}</x-ui.button>
            @elseif((int) $course->status !== 2)<x-ui.button type="submit" name="publish_btn" value="publish" icon="paper-plane">{{ $canPublish ? __('ui.studio.publish') : __('ui.inst.submit_review') }}</x-ui.button>@endif
        </form>
        <p><a class="text-sm text-link" href="{{ route('studio.course', $course->id) }}">{{ __('ui.studio.readiness') }} →</a></p>
    </x-ui.card>
</div>
@endsection
