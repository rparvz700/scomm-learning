@extends('themes.summit.layouts.base')

@section('body')
    {{-- the page is a column that is at least as tall as the window, so the footer always sits at the bottom --}}
    <div class="flex min-h-screen flex-col">
        @include('themes.summit.partials.header')

        <main id="main" class="flex-1">
            @if(session()->hasAny(['success', 'status', 'error']))
                <div class="container-page pt-4">
                    @include('themes.summit.partials.flash')
                </div>
            @endif
            @yield('content')
        </main>
        @include('themes.summit.partials.page-rise')

        @include('themes.summit.partials.footer')
        @auth @include('themes.summit.partials.nudges') @endauth
    </div>
@endsection
