@extends('themes.summit.layouts.app')
@section('title', __('ui.people.add'))
@section('content')
<div class="container-page max-w-xl space-y-4 py-6"><h1 class="text-3xl font-bold text-heading">{{ __('ui.people.add') }}</h1>
    <x-ui.card><form method="POST" action="{{ route('add_user') }}" class="space-y-4">@csrf
        <x-ui.field name="name" :label="__('ui.auth.name')" required><x-ui.input name="name" :value="old('name')" required /></x-ui.field>
        <x-ui.field name="email" :label="__('ui.auth.email')" required><x-ui.input name="email" type="email" :value="old('email')" required /></x-ui.field>
        <x-ui.field name="emp_id" :label="__('ui.admin.emp_id')"><x-ui.input name="emp_id" :value="old('emp_id')" /></x-ui.field>
        <x-ui.field name="company_name" :label="__('ui.org.company')"><x-ui.select name="company_name"><option value="">—</option>@foreach($companies as $slug => $c)<option value="{{ $slug }}" @selected(old('company_name') === $slug)>{{ $c['label'] }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="user_type" :label="__('ui.org.role')" required><x-ui.select name="user_type">@foreach(['student', 'instructor', 'admin'] as $r)<option value="{{ $r }}" @selected(old('user_type', 'student') === $r)>{{ __('ui.people.role_'.$r) }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="password" :label="__('ui.admin.temp_password')" :hint="__('ui.admin.temp_hint')" required><x-ui.input name="password" type="password" required autocomplete="new-password" /></x-ui.field>
        <div class="flex gap-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button><x-ui.button :href="route('people')" variant="ghost">{{ __('ui.common.cancel') }}</x-ui.button></div>
    </form></x-ui.card></div>
@endsection
