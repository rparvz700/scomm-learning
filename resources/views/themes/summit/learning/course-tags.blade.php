@extends('themes.summit.layouts.app')
@section('title', __('ui.career.course_tags'))
@section('content')
<div class="container-page space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.manage.group_lnd') => route('manage', 'lnd'), __('ui.career.skills_title') => route('learning.skills'), __('ui.career.course_tags') => null]" />
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl font-bold text-heading">{{ __('ui.career.course_tags') }}</h1><p class="mt-1 text-sm text-muted">{{ __('ui.career.course_tags_intro') }} {{ trans_choice('ui.career.untagged_n', $untagged, ['count' => $untagged]) }}</p></div>
        <form method="post" action="{{ route('learning.skills.courses.suggest') }}" onsubmit="return confirm(@js(__('ui.career.suggest_confirm')))">@csrf<x-ui.button type="submit" icon="magic">{{ __('ui.career.suggest_tags') }}</x-ui.button></form>
    </div>
    <div data-live-table class="space-y-4">
        <x-ui.table-search :total="$courses->total()" />
        <div class="space-y-2">
            @forelse($courses as $course)
                <form method="post" action="{{ route('learning.skills.courses.save', $course->id) }}" class="flex flex-wrap items-start gap-x-4 gap-y-2 rounded-md border border-line bg-surface p-3">@csrf
                    <div class="w-full min-w-56 sm:w-64"><p class="font-bold text-heading">{{ $course->title }}</p><p class="text-xs text-muted">{{ $course->category?->category_name }}</p></div>
                    <div class="flex min-w-0 flex-1 flex-wrap gap-x-4 gap-y-1">
                        @foreach($areas as $a)<label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="skill_areas[]" value="{{ $a->id }}" @checked($course->skillAreas->contains('id', $a->id))> {{ $a->name() }}</label>@endforeach
                    </div>
                    <x-ui.button type="submit" size="sm" variant="outline" data-keep-enabled>{{ __('ui.common.save') }}</x-ui.button>
                </form>
            @empty
                <x-ui.card><x-ui.empty-state icon="book" :title="request('q') ? __('ui.table.empty_search') : __('ui.paths.none')" /></x-ui.card>
            @endforelse
        </div>
        {{ $courses->links() }}
    </div>
</div>
@endsection
