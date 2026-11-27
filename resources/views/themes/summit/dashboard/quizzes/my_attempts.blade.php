@extends('themes.summit.layouts.app')
@section('title', __('ui.quiz.my_attempts'))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.quiz.my_attempts') }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$attempts->total()" />
    @if($attempts->isEmpty())
        <x-ui.card><x-ui.empty-state icon="clipboard-list" :title="__('ui.my.empty')" /></x-ui.card>
    @else
        <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.quiz.quiz') }}</th><th scope="col">{{ __('ui.course.lecture') === '' ? '' : __('ui.transcript.item') }}</th><th scope="col">%</th><th scope="col">{{ __('ui.learning.status') }}</th></tr></thead><tbody>
            @foreach($attempts as $a)
                <tr><td>@if($a->quiz)<a class="text-link hover:underline" href="{{ $a->quiz->url ? route('single_quiz', [$a->course?->slug, $a->quiz->id]) : '#' }}">{{ $a->quiz->title }}</a>@endif</td><td>{{ $a->course?->title }}</td><td>{{ $a->earned_percent }}</td>
                    <td>@if($a->status === 'finished')<x-ui.badge :variant="$a->passed ? 'success' : 'warning'">{{ $a->passed ? __('ui.quiz.passed') : __('ui.quiz.failed') }}</x-ui.badge>@else<x-ui.badge>{{ $a->status }}</x-ui.badge>@endif</td></tr>
            @endforeach</tbody></table></div>
    @endif
    {{ $attempts->links() }}
</div>
</div>
@endsection
