@extends('themes.summit.layouts.app')
@section('title', __('ui.roles.title'))
@section('content')
<div class="container-page max-w-5xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.roles.title') => null]" />
    <div>
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.roles.title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ __('ui.roles.intro') }}</p>
    </div>

    @foreach($order as $role)
        @php($editable = in_array($role, \App\Support\Access::EDITABLE, true))
        @php($has = $granted[$role] ?? [])
        @php($filter = ['learner' => 'learner', 'instructor' => 'instructor', 'manager' => 'manager', 'lnd_admin' => 'lnd_admin', 'admin' => 'administrator'][$role])
        <x-ui.card class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.people.role_'.($role === 'admin' ? 'administrator' : $role)) }}</h2>
                    <p class="text-sm text-muted">{{ __('ui.people.desc_'.($role === 'admin' ? 'administrator' : $role)) }}</p>
                </div>
                <a href="{{ route('people', ['role' => $filter]) }}" class="text-sm font-bold text-link hover:underline">{{ trans_choice('ui.roles.members', $members[$role], ['count' => $members[$role]]) }}</a>
            </div>

            @if($editable)
                <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-3">@csrf
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach(\App\Support\Access::MANAGED as $perm)
                            <li class="flex items-start gap-3 rounded-md border border-line p-3">
                                <input type="checkbox" name="permissions[]" value="{{ $perm }}" id="{{ $role }}-{{ $perm }}" class="mt-1" @checked(in_array($perm, $has, true))>
                                <label for="{{ $role }}-{{ $perm }}" class="block cursor-pointer"><span class="block font-bold text-heading">{{ __('ui.roles.perm_'.str_replace('.', '_', $perm)) }}</span><span class="block text-sm text-muted">{{ __('ui.roles.desc_'.str_replace('.', '_', $perm)) }}</span></label>
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button>
                        <x-ui.button type="submit" size="sm" variant="ghost" formaction="{{ route('roles.reset', $role) }}" onclick="return confirm('{{ __('ui.roles.confirm_reset') }}')">{{ __('ui.roles.reset') }}</x-ui.button>
                    </div>
                </form>
            @elseif($role === 'admin')
                <p class="text-sm text-muted">{{ __('ui.roles.locked_admin') }}</p>
            @else
                <p class="text-sm text-muted">{{ __('ui.roles.locked_learner') }}</p>
            @endif
        </x-ui.card>
    @endforeach
</div>
@endsection
