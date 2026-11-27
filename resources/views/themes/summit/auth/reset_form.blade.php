@extends('themes.summit.layouts.guest')
@section('title', __('ui.auth.reset_title'))
@section('content')
<x-ui.card class="p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-heading">{{ __('ui.auth.reset_title') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('ui.auth.reset_subtitle') }}</p>
    @include('themes.summit.partials.flash')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.field name="email" :label="__('ui.auth.email')" required>
            <x-ui.input name="email" type="email" :value="old('email', $email)" required autocomplete="username" />
        </x-ui.field>
        <x-ui.field name="password" :label="__('ui.auth.new_password')" required>
            <x-ui.input name="password" type="password" required autofocus autocomplete="new-password" />
        </x-ui.field>
        <x-ui.field name="password_confirmation" :label="__('ui.auth.password_confirmation')" required>
            <x-ui.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.field>
        <x-ui.button type="submit" block>{{ __('ui.auth.submit_reset') }}</x-ui.button>
    </form>
</x-ui.card>
@endsection
