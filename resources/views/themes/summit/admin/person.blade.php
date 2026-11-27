@extends('themes.summit.layouts.app')
@section('title', $person->name)
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.people.title') => route('people'), $person->name => null]" />
    <div>
        <h1 class="text-3xl font-bold text-heading">{{ $person->name }}</h1>
        <p class="mt-1 text-sm text-muted">{{ $person->email }}</p>
    </div>

    <form method="POST" action="{{ route('people.update', $person) }}" class="space-y-6">@csrf
        <x-ui.card class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-heading">{{ __('ui.people.roles') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.people.roles_hint') }} <a class="font-bold text-link hover:underline" href="{{ route('roles.index') }}">{{ __('ui.roles.title') }}</a></p>
            </div>
            <ul class="divide-y divide-line rounded-md border border-line" x-data="{ admin: {{ in_array('administrator', old('roles', $held), true) || $locked ? 'true' : 'false' }} }">
                <li class="flex items-start gap-3 p-3">
                    <input type="checkbox" checked disabled class="mt-1" aria-labelledby="role-learner">
                    <div><p id="role-learner" class="font-bold text-heading">{{ __('ui.people.role_learner') }}</p><p class="text-sm text-muted">{{ __('ui.people.desc_learner') }}</p></div>
                </li>
                @foreach(\App\Support\Access::ASSIGNABLE as $role)
                    @php($forced = $locked && $role === 'administrator')
                    <li class="flex items-start gap-3 p-3">
                        <input type="checkbox" name="roles[]" value="{{ $role }}" id="role-{{ $role }}" class="mt-1" @checked(in_array($role, old('roles', $held), true) || $forced) @disabled($forced) @if($role === 'administrator') x-on:change="admin = $event.target.checked" @endif @if($role === 'instructor') x-bind:disabled="admin" x-bind:checked="admin || $el.checked" @endif>
                        <label for="role-{{ $role }}" class="block cursor-pointer"><span class="block font-bold text-heading">{{ __('ui.people.role_'.$role) }}</span><span class="block text-sm text-muted">{{ __('ui.people.desc_'.$role) }}</span></label>
                    </li>
                @endforeach
            </ul>
            @if($locked)<p class="text-sm text-muted">{{ __('ui.people.locked') }}</p>@endif
            @error('roles.*')<p class="text-sm text-danger">{{ $message }}</p>@enderror
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.people.organisation') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="emp_id" :label="__('ui.admin.emp_id')"><x-ui.input name="emp_id" :value="old('emp_id', $person->emp_id)" /></x-ui.field>
                <x-ui.field name="joined_at" :label="__('ui.org.joined_at')"><x-ui.input name="joined_at" type="date" :value="old('joined_at', $person->joined_at?->format('Y-m-d'))" /></x-ui.field>
                <x-ui.field name="company_name" :label="__('ui.org.company')"><x-ui.select name="company_name"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}" @selected(old('company_name', $person->company_name) === $c->slug)>{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
                <x-ui.field name="manager_email" :label="__('ui.org.manager_email')"><x-ui.input name="manager_email" type="email" :value="old('manager_email', $person->manager?->email)" /></x-ui.field>
                <x-ui.field name="department_id" :label="__('ui.org.department')"><x-ui.select name="department_id"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((int) old('department_id', $person->getAttribute('department_id')) === $d->id)>{{ $d->name }}{{ $d->company ? ' ('.$d->company->name.')' : '' }}</option>@endforeach</x-ui.select></x-ui.field>
                <x-ui.field name="designation_id" :label="__('ui.org.designation')"><x-ui.select name="designation_id"><option value="">—</option>@foreach($designations as $d)<option value="{{ $d->id }}" @selected((int) old('designation_id', $person->getAttribute('designation_id')) === $d->id)>{{ $d->name }}</option>@endforeach</x-ui.select></x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.people.access') }}</h2>
            @if($locked)
                <input type="hidden" name="active_status" value="{{ \App\Models\User::STATUS_ACTIVE }}">
                <p class="text-sm text-muted">{{ __('ui.people.status_1') }} · {{ __('ui.people.locked') }}</p>
            @else
                <x-ui.field name="active_status" :label="__('ui.learning.status')"><x-ui.select name="active_status" class="w-auto">@foreach([1, 0, 2] as $s)<option value="{{ $s }}" @selected((int) old('active_status', $person->active_status) === $s)>{{ __('ui.people.status_'.$s) }}</option>@endforeach</x-ui.select></x-ui.field>
            @endif
        </x-ui.card>

        <div class="flex gap-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button><x-ui.button :href="route('people')" variant="ghost">{{ __('ui.people.back') }}</x-ui.button></div>
    </form>

    {{-- password reset: its own form, outside the form above --}}
    <x-ui.card class="space-y-4" x-data="{ mode: 'generate' }">
        <div><h2 class="text-lg font-bold text-heading">{{ __('ui.people.reset_title') }}</h2><p class="text-sm text-muted">{{ __('ui.people.reset_intro') }}</p></div>
        @if(session('temp_password'))
            <x-ui.alert type="success">
                <p class="font-bold">{{ __('ui.people.reset_temp') }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-3"><code id="temp-password" class="rounded-sm bg-surface px-3 py-1.5 text-lg font-bold tracking-wider text-ink">{{ session('temp_password') }}</code>
                    <button type="button" class="cursor-pointer text-sm font-bold underline" x-on:click="navigator.clipboard.writeText(document.getElementById('temp-password').innerText); $el.innerText = @js(__('ui.people.reset_copied'))">{{ __('ui.people.reset_copy') }}</button></p>
                <p class="mt-1 text-xs">{{ __('ui.people.reset_temp_hint') }}</p>
            </x-ui.alert>
        @endif
        @if($person->id === auth()->id())
            <p class="text-sm text-muted">{{ __('ui.people.reset_self') }}</p>
        @else
            <form method="POST" action="{{ route('people.password', $person) }}" class="space-y-3" onsubmit="return confirm(@js(__('ui.people.reset_confirm', ['name' => $person->name])))">@csrf
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="generate" x-model="mode"> {{ __('ui.people.reset_generate') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="set" x-model="mode"> {{ __('ui.people.reset_set') }}</label>
                </div>
                <div x-show="mode === 'set'" x-cloak class="max-w-sm"><x-ui.field name="password" :label="__('ui.people.reset_new')" :hint="__('ui.people.reset_min')"><x-ui.input type="password" name="password" autocomplete="new-password" minlength="8" x-bind:required="mode === 'set'" /></x-ui.field></div>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="must_change" value="1" class="mt-1" checked><span><span class="font-bold text-ink">{{ __('ui.people.reset_must') }}</span><span class="block text-xs text-muted">{{ __('ui.people.reset_must_hint') }}</span></span></label>
                <x-ui.button type="submit" variant="outline" icon="key">{{ __('ui.people.reset_button') }}</x-ui.button>
            </form>
        @endif
    </x-ui.card>
</div>
@endsection
