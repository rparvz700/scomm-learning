@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.assignments'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.inst.assignments') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.assignments') }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$courses->total()" />
    @if($courses->isEmpty())<x-ui.card><x-ui.empty-state icon="tasks" :title="__('ui.my.empty')" /></x-ui.card>@else
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.studio.course') }}</th><th scope="col">{{ __('ui.inst.submissions') }}</th><th scope="col">{{ __('ui.inst.waiting') }}</th><th></th></tr></thead><tbody>
        @foreach($courses as $course)
            <tr><td class="font-bold">{{ $course->title }}</td><td>{{ $course->assignment_submissions_count }}</td><td>@if($course->assignment_submissions_waiting_count)<x-ui.badge variant="warning">{{ $course->assignment_submissions_waiting_count }}</x-ui.badge>@else 0 @endif</td>
                <td class="text-end"><x-ui.button :href="route('courses_assignments', $course->id)" variant="outline" size="sm">{{ __('ui.inst.assignments') }}</x-ui.button></td></tr>
        @endforeach</tbody></table></div>@endif
    {{ $courses->links() }}
</div>
</div>
@endsection
