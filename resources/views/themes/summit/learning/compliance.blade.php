@extends('themes.summit.layouts.app')
@section('title', __('ui.learning.compliance_title'))
@section('content')
<div class="container-page space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.learning.compliance_title') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.learning.compliance_title') }}</h1>

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-ui.field name="company" :label="__('ui.org.company')"><x-ui.select name="company" class="w-auto"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}" @selected(request('company') === $c->slug)>{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="department" :label="__('ui.org.department')"><x-ui.select name="department" class="w-auto"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((int) request('department') === $d->id)>{{ $d->name }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.button type="submit" size="sm">{{ __('ui.catalogue.apply') }}</x-ui.button>
    </form>

<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$summary->total()" />
    @if($summary->isEmpty())
        <x-ui.card><x-ui.empty-state icon="chart-bar" :title="__('ui.learning.no_data')" /></x-ui.card>
    @else
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col">{{ __('ui.learning.item') }}</th><th scope="col">{{ __('ui.learning.assigned_count') }}</th><th scope="col">{{ __('ui.status.completed') }}</th><th scope="col">{{ __('ui.status.in_progress') }}</th><th scope="col">{{ __('ui.status.not_started') }}</th><th scope="col">{{ __('ui.status.overdue') }}</th><th scope="col" class="w-48">%</th><th scope="col"><span class="sr-only">CSV</span></th></tr></thead>
            <tbody>
            @foreach($summary as $row)
                <tr>
                    <td><a class="text-link hover:underline" href="{{ request()->fullUrlWithQuery(['item' => $row['item']->id]) }}">{{ $row['item']->title }}</a></td>
                    <td>{{ $row['assigned'] }}</td><td>{{ $row['completed'] }}</td><td>{{ $row['in_progress'] }}</td><td>{{ $row['not_started'] }}</td>
                    <td>@if($row['overdue'])<x-ui.badge variant="danger">{{ $row['overdue'] }}</x-ui.badge>@else 0 @endif</td>
                    <td><x-ui.progress :value="$row['percent']" /></td>
                    <td><a class="text-link" href="{{ request()->fullUrlWithQuery(['item' => $row['item']->id, 'format' => 'csv']) }}" aria-label="CSV"><x-ui.icon name="download" /></a></td>
                </tr>
            @endforeach
            </tbody></table></div>
    @endif
    {{ $summary->links() }}
    </div>

    @if($selected)
        <section class="space-y-3">
            <h2 class="text-xl font-bold text-heading">{{ $selected->title }}</h2>
            <div data-live-table class="space-y-4">
            <x-ui.table-search name="pq" page-name="pp" :total="$people->total()" />
            <div class="overflow-x-auto"><table class="table-ui">
                <thead><tr><th scope="col">{{ __('ui.learning.person') }}</th><th scope="col">{{ __('ui.org.department') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th scope="col">%</th><th scope="col">{{ __('ui.learning.due') }}</th></tr></thead>
                <tbody>@foreach($people as $p)
                    <tr><td>{{ $p['name'] }} <span class="text-xs text-muted">{{ $p['employee_id'] }}</span></td><td>{{ $p['department'] }}</td>
                        <td>@if($p['overdue'])<x-ui.badge variant="danger">{{ __('ui.status.overdue') }}</x-ui.badge>@else<x-ui.badge variant="{{ $p['status'] === 'completed' ? 'success' : 'neutral' }}">{{ __('ui.status.'.$p['status']) }}</x-ui.badge>@endif</td>
                        <td>{{ $p['progress'] }}</td><td>{{ $p['due'] }}</td></tr>
                @endforeach</tbody></table></div>
            {{ $people->links() }}
            </div>
        </section>
    @endif
</div>
@endsection
