@extends('themes.summit.layouts.guest')
@section('title', __('ui.auth.register_title'))
@section('content')
<x-ui.card class="p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-heading">{{ __('ui.auth.register_title') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('ui.auth.register_subtitle') }}</p>
    @include('themes.summit.partials.flash')
    <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
        @csrf
        <x-ui.field name="name" :label="__('ui.auth.name')" required>
            <x-ui.input name="name" :value="old('name')" required autofocus autocomplete="name" />
        </x-ui.field>
        <x-ui.field name="email" :label="__('ui.auth.email')" required>
            <x-ui.input name="email" type="email" :value="old('email')" required autocomplete="username" />
        </x-ui.field>
        <x-ui.field name="password" :label="__('ui.auth.password')" required>
            <x-ui.input name="password" type="password" required autocomplete="new-password" />
        </x-ui.field>
        <x-ui.field name="password_confirmation" :label="__('ui.auth.password_confirmation')" required>
            <x-ui.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.field>
        <x-ui.button type="submit" block>{{ __('ui.auth.submit_register') }}</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm text-muted">{{ __('ui.auth.have_account') }} <a href="{{ route('login') }}" class="text-link font-bold">{{ __('ui.auth.submit_login') }}</a></p>
</x-ui.card>
@endsection
