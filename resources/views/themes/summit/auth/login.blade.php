@extends('themes.summit.layouts.guest')
@section('title', __('ui.auth.login_title'))
@section('content')
<x-ui.card class="p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-heading">{{ __('ui.auth.login_title') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('ui.auth.login_subtitle') }}</p>
    @include('themes.summit.partials.flash')
    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
        @csrf
        <x-ui.field name="email" :label="__('ui.auth.email')" required>
            <x-ui.input name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
        </x-ui.field>
        <x-ui.field name="password" :label="__('ui.auth.password')" required>
            <x-ui.input name="password" type="password" required autocomplete="current-password" />
        </x-ui.field>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-ui.checkbox name="remember" value="1" :label="__('ui.auth.remember')" :checked="old('remember')" />
            <a href="{{ route('password.request') }}" class="text-sm text-link">{{ __('ui.auth.forgot') }}</a>
        </div>
        <x-ui.button type="submit" block>{{ __('ui.auth.submit_login') }}</x-ui.button>
    </form>
    @if(config('sso.enabled'))
        <div class="mt-5 border-t border-line pt-5"><x-ui.button :href="route('sso.redirect')" variant="outline" block icon="id-badge">{{ config('sso.button_label') }}</x-ui.button></div>
    @endif
    @if(config('lms.allow_registration'))
        <p class="mt-6 text-center text-sm text-muted">{{ __('ui.auth.no_account') }} <a href="{{ route('register') }}" class="text-link font-bold">{{ __('ui.auth.register_link') }}</a></p>
    @endif
</x-ui.card>
@endsection
