@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.quiz_attempts'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.inst.quiz_attempts') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.quiz_attempts') }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$courses->total()" />
    @if($courses->isEmpty())<x-ui.card><x-ui.empty-state icon="clipboard-list" :title="__('ui.my.empty')" /></x-ui.card>@else
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.studio.course') }}</th><th scope="col">{{ __('ui.inst.attempts') }}</th><th></th></tr></thead><tbody>
        @foreach($courses as $course)<tr><td class="font-bold">{{ $course->title }}</td><td>{{ $course->quiz_attempts_count }}</td><td class="text-end"><x-ui.button :href="route('courses_quizzes', $course->id)" variant="outline" size="sm">{{ __('ui.course.quiz') }}</x-ui.button></td></tr>@endforeach
    </tbody></table></div>@endif
    {{ $courses->links() }}
</div>
</div>
@endsection
