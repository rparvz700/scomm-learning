@extends('themes.summit.layouts.app')
@section('title', __('ui.org.title'))
@section('content')
<div class="container-page space-y-8 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.org.title') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.org.title') }}</h1>
    <p class="text-sm text-muted">{{ __('ui.org.intro') }}</p>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.org.companies') }}</h2>
            <ul class="divide-y divide-line text-sm">
                @foreach($companies as $c)
                    <li class="flex justify-between py-2"><span>{{ $c->name }} <span class="text-muted">({{ $c->slug }})</span></span><x-ui.badge>{{ $c->users_count }}</x-ui.badge></li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('org.companies.store') }}" class="space-y-3">@csrf
                <x-ui.field name="slug" :label="__('ui.org.code')"><x-ui.input name="slug" required /></x-ui.field>
                <x-ui.field name="name" :label="__('ui.org.name')"><x-ui.input name="name" required /></x-ui.field>
                <x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.org.add') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.org.departments') }}</h2>
            <ul class="divide-y divide-line text-sm">
                @foreach($departments as $d)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span>{{ $d->name }} <span class="text-muted">{{ $d->company?->name }}</span></span>
                        <span class="flex items-center gap-2"><x-ui.badge>{{ $d->users_count }}</x-ui.badge>
                            <form method="POST" action="{{ route('org.departments.destroy', $d) }}">@csrf @method('DELETE')<button class="cursor-pointer text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form></span>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('org.departments.store') }}" class="space-y-3">@csrf
                <x-ui.field name="company_id" :label="__('ui.org.company')"><x-ui.select name="company_id"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
                <x-ui.field name="name" :label="__('ui.org.name')"><x-ui.input name="name" required /></x-ui.field>
                <x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.org.add') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.org.designations') }}</h2>
            <ul class="divide-y divide-line text-sm">
                @foreach($designations as $d)
                    <li class="flex items-center justify-between gap-2 py-2"><span>{{ $d->name }}</span>
                        <span class="flex items-center gap-2"><x-ui.badge>{{ $d->users_count }}</x-ui.badge>
                            <form method="POST" action="{{ route('org.designations.destroy', $d) }}">@csrf @method('DELETE')<button class="cursor-pointer text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form></span>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('org.designations.store') }}" class="space-y-3">@csrf
                <x-ui.field name="name" :label="__('ui.org.name')"><x-ui.input name="name" required /></x-ui.field>
                <x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.org.add') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    <x-ui.card class="max-w-3xl space-y-4">
        <h2 class="text-lg font-bold text-heading">{{ __('ui.org.assign') }}</h2>
        <form method="POST" action="{{ route('org.assign') }}" class="grid gap-3 sm:grid-cols-2">@csrf
            <x-ui.field name="email" :label="__('ui.auth.email')" required><x-ui.input name="email" type="email" required /></x-ui.field>
            <x-ui.field name="manager_email" :label="__('ui.org.manager_email')"><x-ui.input name="manager_email" type="email" /></x-ui.field>
            <x-ui.field name="company_name" :label="__('ui.org.company')"><x-ui.select name="company_name"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="department_id" :label="__('ui.org.department')"><x-ui.select name="department_id"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }} {{ $d->company ? '('.$d->company->name.')' : '' }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="designation_id" :label="__('ui.org.designation')"><x-ui.select name="designation_id"><option value="">—</option>@foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="joined_at" :label="__('ui.org.joined_at')"><x-ui.input name="joined_at" type="date" /></x-ui.field>
            <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button></div>
        </form>
    </x-ui.card>

    <p class="max-w-3xl text-sm text-muted">{{ __('ui.people.roles_moved') }} <a class="font-bold text-link hover:underline" href="{{ route('people') }}">{{ __('ui.people.title') }}</a></p>
</div>
@endsection
