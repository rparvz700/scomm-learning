@extends('themes.summit.layouts.app')
@section('title', __('ui.user.change_password'))
@section('content')
<div class="container-page max-w-lg space-y-6 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.user.change_password') }}</h1>
    <x-ui.card>
        <form method="POST" action="{{ route('profile_reset_password_post') }}" class="space-y-4">@csrf
            <x-ui.field name="old_password" :label="__('ui.settings.current_password')" required><x-ui.input name="old_password" type="password" required autocomplete="current-password" /></x-ui.field>
            <x-ui.field name="new_password" :label="__('ui.auth.new_password')" required><x-ui.input name="new_password" type="password" required autocomplete="new-password" /></x-ui.field>
            <x-ui.field name="new_password_confirmation" :label="__('ui.auth.password_confirmation')" required><x-ui.input name="new_password_confirmation" type="password" required autocomplete="new-password" /></x-ui.field>
            <x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
