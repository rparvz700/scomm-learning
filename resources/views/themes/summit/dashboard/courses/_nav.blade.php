@php
    $tabs = [
        'edit_course_information' => ['ui.inst.tab_info', route('edit_course_information', $course->id)],
        'studio.outline' => ['ui.outline.title', route('studio.outline', $course->id)],
        'edit_course_enrollment' => ['ui.inst.tab_enrolment', route('edit_course_enrollment', $course->id)],
        'edit_course_drip' => ['ui.inst.tab_drip', route('edit_course_drip', $course->id)],
        'publish_course' => ['ui.studio.publish', route('publish_course', $course->id)],
        'studio.course' => ['ui.studio.hub', route('studio.course', $course->id)],
    ];
@endphp
<x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), $course->title => null]" />
<nav class="flex flex-wrap gap-1 border-b border-line" aria-label="{{ __('ui.studio.title') }}">
    @foreach($tabs as $route => [$label, $href])
        <a href="{{ $href }}" @if(request()->routeIs($route)) aria-current="page" @endif class="-mb-px border-b-2 px-4 py-2.5 text-sm font-bold {{ request()->routeIs($route) ? 'border-brand text-heading' : 'border-transparent text-muted hover:text-ink' }}">{{ __($label) }}</a>
    @endforeach
</nav>
