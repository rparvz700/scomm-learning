@extends('themes.summit.layouts.app')
@section('title', __('ui.people.title'))
@section('content')
<div class="container-page space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.people.title') => null]" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.people.title') }} <span class="text-lg font-normal text-muted">({{ $people->total() }})</span></h1>
        <div class="flex gap-2"><x-ui.button :href="route('roles.index')" variant="outline" size="sm" icon="shield-alt">{{ __('ui.roles.title') }}</x-ui.button> <x-ui.button :href="request()->fullUrlWithQuery(['format' => 'csv'])" variant="outline" size="sm" icon="download">CSV</x-ui.button>
            <x-ui.button :href="route('add_user')" size="sm" icon="plus">{{ __('ui.people.add') }}</x-ui.button></div>
    </div>
    <div data-live-table class="space-y-4">
    <form method="GET" data-table-search class="flex flex-wrap items-end gap-3">
        <x-ui.field name="q" :label="__('ui.search.label')"><x-ui.input type="search" name="q" :value="request('q')" /></x-ui.field>
        <x-ui.field name="company" :label="__('ui.org.company')"><x-ui.select name="company" class="w-auto"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}" @selected(request('company') === $c->slug)>{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="department" :label="__('ui.org.department')"><x-ui.select name="department" class="w-auto"><option value="">—</option>@foreach($departments as $id => $name)<option value="{{ $id }}" @selected((int) request('department') === $id)>{{ $name }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="role" :label="__('ui.org.role')"><x-ui.select name="role" class="w-auto"><option value="">—</option>@foreach(['administrator', 'lnd_admin', 'manager', 'instructor', 'learner'] as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ $r === 'learner' ? __('ui.people.filter_learner') : __('ui.people.role_'.$r) }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="status" :label="__('ui.learning.status')"><x-ui.select name="status" class="w-auto"><option value="">—</option>@foreach([1, 0, 2] as $s)<option value="{{ $s }}" @selected((string) request('status') === (string) $s)>{{ __('ui.people.status_'.$s) }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.button type="submit" size="sm">{{ __('ui.catalogue.apply') }}</x-ui.button>
    </form>
    <div class="overflow-x-auto"><table class="table-ui">
        <thead><tr><th scope="col">{{ __('ui.learning.person') }}</th><th scope="col">{{ __('ui.org.company') }}</th><th scope="col">{{ __('ui.org.department') }}</th><th scope="col">{{ __('ui.org.designation') }}</th><th scope="col">{{ __('ui.org.manager_email') }}</th><th scope="col">{{ __('ui.people.roles') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($people as $p)
            <tr>
                <td><a href="{{ route('people.edit', $p) }}" class="font-bold text-link hover:underline">{{ $p->name }}</a><br><span class="text-xs text-muted">{{ $p->email }} {{ $p->emp_id }}</span></td>
                <td>{{ $p->company_name }}</td>
                <td>{{ $departments[$p->getAttribute('department_id')] ?? '' }}</td>
                <td>{{ $designations[$p->getAttribute('designation_id')] ?? '' }}</td>
                <td>{{ $managers[$p->getAttribute('manager_id')] ?? '' }}</td>
                <td><span class="flex flex-wrap gap-1">@forelse(array_diff(\App\Support\Access::held($p), $p->isAdmin() ? ['instructor'] : []) as $r)<x-ui.badge :variant="$r === 'administrator' ? 'danger' : 'info'">{{ __('ui.people.role_'.$r) }}</x-ui.badge>@empty<span class="text-sm text-muted">{{ __('ui.people.role_learner') }}</span>@endforelse</span></td>
                <td><x-ui.badge :variant="[1 => 'success', 0 => 'warning', 2 => 'danger'][$p->active_status] ?? 'neutral'">{{ __('ui.people.status_'.(int) $p->active_status) }}</x-ui.badge></td>
                <td class="whitespace-nowrap text-end"><x-ui.button :href="route('people.edit', $p)" size="sm" variant="outline">{{ __('ui.people.edit') }}</x-ui.button> @if($p->id !== auth()->id() && $p->id !== 1)<form method="POST" action="{{ route('user_block_unblock') }}">@csrf<input type="hidden" name="user_id" value="{{ $p->id }}"><x-ui.button type="submit" size="sm" variant="ghost">{{ $p->active_status == 2 ? __('ui.admin.unblock') : __('ui.admin.block') }}</x-ui.button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-muted">{{ __('ui.my.empty') }}</td></tr>
        @endforelse
        </tbody></table></div>
    {{ $people->links() }}
    </div>
</div>
@endsection
