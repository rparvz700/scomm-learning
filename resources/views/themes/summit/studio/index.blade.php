@extends('themes.summit.layouts.app')
@section('title', __('ui.studio.title'))
@section('content')
<div class="container-page space-y-6 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.studio.title') }}</h1>
        <div class="flex gap-2">
            <x-ui.button :href="route('studio.import')" variant="outline" size="sm" icon="upload">{{ __('ui.studio.import') }}</x-ui.button>
            <x-ui.button :href="route('create_course')" size="sm" icon="plus">{{ __('ui.studio.new_course') }}</x-ui.button>
        </div>
    </div>
    @include('themes.summit.manage._todo', ['group' => 'teach'])
    <nav class="flex flex-wrap gap-2" aria-label="{{ __('ui.studio.tools') }}">
        <x-ui.button :href="route('courses_has_assignments')" variant="outline" size="sm" icon="tasks">{{ __('ui.inst.assignments') }}</x-ui.button>
        <x-ui.button :href="route('courses_has_quiz')" variant="outline" size="sm" icon="clipboard-list">{{ __('ui.inst.quiz_attempts') }}</x-ui.button>
        <x-ui.button :href="route('instructor_discussions')" variant="outline" size="sm" icon="comments">{{ __('ui.inst.discussions') }}</x-ui.button>
        <x-ui.button :href="route('my_courses_reviews')" variant="outline" size="sm" icon="star">{{ __('ui.inst.course_reviews') }}</x-ui.button>
    </nav>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$courses->total()" />
    @if($courses->isEmpty())
        <x-ui.card><x-ui.empty-state icon="book" :title="__('ui.studio.none')"><x-ui.button :href="route('studio.import')" size="sm">{{ __('ui.studio.start_template') }}</x-ui.button></x-ui.empty-state></x-ui.card>
    @else
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col">{{ __('ui.studio.course') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th scope="col">{{ __('ui.studio.readiness') }}</th><th scope="col"><span class="sr-only">{{ __('ui.common.edit') }}</span></th></tr></thead>
            <tbody>
            @foreach($courses as $course)
                @php($st = $stats[$course->id])
                <tr>
                    <td><a href="{{ route('studio.course', $course->id) }}" class="font-bold text-link hover:underline">{{ $course->title }}</a></td>
                    <td><x-ui.badge :variant="['0' => 'neutral', '1' => 'success', '2' => 'warning', '3' => 'danger', '4' => 'neutral'][(string) $course->status] ?? 'neutral'">{{ __('ui.studio.status_'.(int) $course->status) }}</x-ui.badge></td>
                    <td>@if($st['errors'])<x-ui.badge variant="danger">{{ trans_choice('ui.studio.n_errors', $st['errors'], ['count' => $st['errors']]) }}</x-ui.badge>@endif
                        @if($st['warnings'])<x-ui.badge variant="warning">{{ trans_choice('ui.studio.n_warnings', $st['warnings'], ['count' => $st['warnings']]) }}</x-ui.badge>@endif
                        @unless($st['errors'] || $st['warnings'])<x-ui.badge variant="success" icon="check">{{ __('ui.studio.ready') }}</x-ui.badge>@endunless</td>
                    <td class="space-x-1 text-end whitespace-nowrap"><x-ui.button :href="route('studio.outline', $course->id)" variant="outline" size="sm">{{ __('ui.common.edit') }}</x-ui.button><x-ui.button :href="route('edit_course_information', $course->id)" variant="ghost" size="sm" icon="info-circle">{{ __('ui.inst.tab_info') }}</x-ui.button><x-ui.button :href="route('studio.export', $course->id)" variant="ghost" size="sm" icon="download">{{ __('ui.studio.export') }}</x-ui.button><x-ui.button :href="route('studio.course', $course->id)" variant="ghost" size="sm" icon="cog">{{ __('ui.studio.hub') }}</x-ui.button></td>
                </tr>
            @endforeach
            </tbody></table></div>
    @endif
    {{ $courses->links() }}
</div>
</div>
@endsection
