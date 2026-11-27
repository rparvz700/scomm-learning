@extends('themes.summit.layouts.base')

@section('body')
    <div class="flex min-h-screen flex-col">
        <header class="bg-header text-white">
            <div class="container-page flex h-16 items-center justify-between gap-3">
                <a href="{{ url('/') }}" aria-label="{{ __('ui.app.name') }}"><img src="{{ asset('themes/summit/brand/logo-full-on-dark.svg') }}" alt="{{ __('ui.app.name') }}" class="h-8 w-auto"></a>
                <div class="flex items-center gap-2">
                    @include('themes.summit.partials.theme-toggle')
                    @include('themes.summit.partials.language-switch')
                </div>
            </div>
        </header>

        <main id="main" class="flex flex-1 items-center justify-center px-4 py-10">
            <div class="w-full max-w-md">
                @yield('content')
            </div>
        </main>
        @include('themes.summit.partials.page-rise')

        @include('themes.summit.partials.footer')
    </div>
@endsection
