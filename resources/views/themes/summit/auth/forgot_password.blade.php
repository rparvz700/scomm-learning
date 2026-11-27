@extends('themes.summit.layouts.guest')
@section('title', __('ui.auth.forgot_title'))
@section('content')
<x-ui.card class="p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-heading">{{ __('ui.auth.forgot_title') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('ui.auth.forgot_subtitle') }}</p>
    @include('themes.summit.partials.flash')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf
        <x-ui.field name="email" :label="__('ui.auth.email')" required>
            <x-ui.input name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
        </x-ui.field>
        <x-ui.button type="submit" block>{{ __('ui.auth.submit_forgot') }}</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-link">{{ __('ui.auth.back_to_login') }}</a></p>
</x-ui.card>
@endsection
