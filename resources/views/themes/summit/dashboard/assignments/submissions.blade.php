@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.submissions'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.assignments') => route('courses_assignments', $assignment->course_id), $assignment->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $assignment->title }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$submissions->total()" />
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.inst.student') }}</th><th scope="col">{{ __('ui.inst.total_number') }} / {{ __('ui.inst.pass_number') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th></th></tr></thead><tbody>
        @forelse($submissions as $s)
            <tr><td>{{ $s->student?->name }}<br><span class="text-xs text-muted">{{ $s->created_at?->translatedFormat('j M Y H:i') }}</span></td><td>{{ $assignment->option('total_number') }} / {{ $assignment->option('pass_number') }}</td>
                <td><x-ui.badge :variant="$s->is_evaluated ? 'success' : 'warning'">{{ $s->is_evaluated ? __('ui.inst.evaluated') : __('ui.inst.pending') }}</x-ui.badge></td>
                <td class="text-end"><x-ui.button :href="route('assignment_submission', $s->id)" variant="outline" size="sm">{{ __('ui.inst.view') }}</x-ui.button></td></tr>
        @empty
            <tr><td colspan="4" class="text-muted">{{ __('ui.my.empty') }}</td></tr>
        @endforelse</tbody></table></div>
    {{ $submissions->links() }}
</div>
</div>
@endsection
