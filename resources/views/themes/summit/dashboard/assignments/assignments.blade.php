@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.assignments'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.assignments') => route('courses_has_assignments'), $course->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $course->title }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$assignments->total()" />
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.inst.assignment') }}</th><th scope="col">{{ __('ui.inst.submissions') }}</th><th></th></tr></thead><tbody>
        @forelse($assignments as $a)
            <tr><td class="font-bold">{{ $a->title }}</td><td>{{ $a->submissions->count() }}</td><td class="text-end"><x-ui.button :href="route('assignment_submissions', $a->id)" variant="outline" size="sm">{{ __('ui.inst.submissions') }}</x-ui.button></td></tr>
        @empty
            <tr><td colspan="3" class="text-muted">{{ __('ui.my.empty') }}</td></tr>
        @endforelse</tbody></table></div>
    {{ $assignments->links() }}
</div>
</div>
@endsection
