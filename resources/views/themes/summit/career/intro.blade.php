@extends('themes.summit.layouts.app')
@section('title', __('ui.career.title'))
@section('content')
<div class="container-page max-w-3xl space-y-6 py-8">
    <x-ui.card :padding="false" class="overflow-hidden">
        <div class="space-y-3 bg-linear-to-br from-navy-800 to-blue-700 p-6 text-white sm:p-8">
            <x-ui.icon name="bullseye" class="text-4xl opacity-90" />
            <h1 class="text-3xl font-extrabold leading-tight sm:text-4xl">{{ __('ui.career.title') }}</h1>
            <p class="max-w-xl text-base opacity-90">{{ __('ui.career.intro') }}</p>
        </div>
        <div class="space-y-4 p-6 sm:p-8">
            <ul class="grid gap-3 text-sm sm:grid-cols-3">
                <li class="flex gap-2"><x-ui.icon name="clock" class="mt-0.5 text-muted" /> {{ __('ui.career.about_time') }}</li>
                <li class="flex gap-2"><x-ui.icon name="lock" class="mt-0.5 text-muted" /> {{ __('ui.career.about_private') }}</li>
                <li class="flex gap-2"><x-ui.icon name="check-circle" class="mt-0.5 text-muted" /> {{ __('ui.career.about_real') }}</li>
            </ul>
            @if($goal)
                <x-ui.alert type="info">{{ __('ui.career.have_goal') }} <a class="font-bold underline" href="{{ route('career.goal') }}">{{ __('ui.career.see_goal') }}</a></x-ui.alert>
            @endif
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('career.step', 1)" icon="play">{{ $draft ? __('ui.career.continue') : ($goal ? __('ui.career.retake') : __('ui.career.start')) }}</x-ui.button>
                @if($draft && $draft->direction && $draft->skill_area_ids)<x-ui.button :href="route('career.result')" variant="outline">{{ __('ui.career.see_result') }}</x-ui.button>@endif
            </div>
            <p class="text-xs text-muted">{{ __('ui.career.guidance') }}</p>
        </div>
    </x-ui.card>
</div>
@endsection
