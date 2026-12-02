@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.quiz_attempts'))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.quiz_attempts') => route('courses_has_quiz'), $quiz->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $quiz->title }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$attempts->total()" />
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.inst.student') }}</th><th scope="col">{{ __('ui.inst.score') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th></th></tr></thead><tbody>
        @forelse($attempts as $a)
            <tr><td>{{ $a->user?->name ?? __('ui.common.deleted_user') }}</td><td>{{ $a->earned_scores }} / {{ $a->total_scores }}</td><td><x-ui.badge :variant="$a->status === 'finished' ? 'success' : 'warning'">{{ $a->status }}</x-ui.badge></td>
                <td class="text-end"><x-ui.button :href="route('attempt_detail', $a->id)" variant="outline" size="sm">{{ __('ui.inst.review') }}</x-ui.button></td></tr>
        @empty<tr><td colspan="4" class="text-muted">{{ __('ui.my.empty') }}</td></tr>@endforelse</tbody></table></div>
    {{ $attempts->links() }}
</div>
</div>
@endsection
