@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.tab_enrolment'))
@section('content')
<div class="container-page max-w-3xl space-y-6 py-6">
    @include('themes.summit.dashboard.courses._nav')
    <x-ui.card><form method="POST" action="" class="space-y-4">@csrf
        <x-ui.switch name="require_login" :checked="(bool) $course->require_login" :label="__('ui.inst.require_login')" />
        <x-ui.switch name="require_enroll" :checked="(bool) $course->require_enroll" :label="__('ui.inst.require_enroll')" />
        <x-ui.switch name="require_approval" :checked="(bool) $course->require_approval" :label="__('ui.inst.require_approval')" />
        <p class="text-sm text-muted">{{ __('ui.inst.enrol_hint') }} <a class="text-link" href="{{ route('learning.assignments') }}">{{ __('ui.learning.assignments_title') }}</a></p>
        <x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button>
    </form></x-ui.card>
</div>
@endsection
