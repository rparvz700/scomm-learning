<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr" @if(auth()->check() && auth()->user()->theme) data-theme="{{ auth()->user()->theme }}" @endif @if(auth()->check() && auth()->user()->get_option('reduce_motion')) data-motion="off" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif{{ get_option('site_title', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('themes/summit/favicon.svg') }}">
    <script>
        /* apply the stored theme before first paint (no flash); a signed-in user's saved theme is rendered by the server */
        try { var t = localStorage.getItem('summit-theme'); if (t && !document.documentElement.dataset.theme) document.documentElement.dataset.theme = t; } catch (e) {}
    </script>
    @if(vite_ready())
        @vite(['resources/css/summit.css', 'resources/js/summit.js'])
        <style>#main h1[tabindex="-1"]:focus,#main h1[tabindex="-1"]:focus-visible{outline:none;box-shadow:none}</style>
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/line-awesome.min.css') }}">
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-screen" x-data>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[70] focus:m-2 focus:rounded-sm focus:bg-brand focus:px-4 focus:py-2 focus:text-on-brand">{{ __('ui.nav.skip') }}</a>
    @yield('body')
    <x-ui.toasts />
    @include('themes.summit.partials.page-loader')
    @livewireScripts
    @stack('scripts')
</body>
</html>
