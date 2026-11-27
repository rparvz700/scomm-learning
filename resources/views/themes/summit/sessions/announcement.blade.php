@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
@php($letter = \App\Services\Training\AnnouncementLetter::build($announcement))
<div class="container-page max-w-3xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.ann.open_title') => route('sessions.open'), $session->title => null]" />
    @if($preview)<x-ui.alert type="info">{{ __('ui.ann.preview_note') }}</x-ui.alert>@endif

    <x-ui.card :padding="false" class="overflow-hidden">
        {{-- title band --}}
        <div class="space-y-3 border-b border-line bg-surface-2 p-5 sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge variant="info" icon="bullhorn">{{ __('ui.ann.badge') }}</x-ui.badge>
                @if($session->focus)<x-ui.badge variant="info">{{ $session->focus }}</x-ui.badge>@endif
                <x-ui.badge>{{ __('ui.sessions.mode_'.$session->mode) }}</x-ui.badge>
                @if($session->mandatory)<x-ui.badge variant="mandatory">{{ __('ui.catalogue.mandatory') }}</x-ui.badge>@endif
            </div>
            <h1 class="text-3xl font-extrabold leading-tight text-heading sm:text-4xl">{{ $session->title }}</h1>
            <p class="flex flex-wrap items-center gap-2 text-sm font-bold text-ink"><x-ui.icon name="clock" /> {{ __('ui.ann.closes_at', ['when' => $announcement->closes_at->translatedFormat('j M Y, H:i')]) }}
                @if($left !== null)<x-ui.badge :variant="$left === 0 ? 'warning' : 'success'">{{ trans_choice('ui.ann.seats_left', $left, ['count' => $left]) }}</x-ui.badge>@endif</p>
        </div>

        <div class="space-y-6 p-5 text-base text-ink sm:p-7">@include('themes.summit.sessions._letter', ['letter' => $letter])</div>

        {{-- the answer --}}
        <div class="flex flex-wrap items-center gap-4 border-t border-line bg-surface-2 p-5 sm:p-7">
            @if($joined)<x-ui.badge variant="success" icon="check">{{ __('ui.ann.already_in') }}</x-ui.badge> <a class="text-sm font-bold text-link hover:underline" href="{{ route('sessions.show', $session->id) }}">{{ __('ui.ann.see_session') }}</a>
            @else @include('themes.summit.sessions._interest-actions', ['announcement' => $announcement, 'interest' => $interest, 'left' => $left]) @endif
            @if($letter['nomination'] && $open)<x-ui.button :href="$letter['nomination']['url']" target="_blank" rel="noopener noreferrer" variant="outline" icon="external-link-alt">{{ $letter['nomination']['label'] }}<span class="sr-only"> {{ __('ui.squiz.new_tab') }}</span></x-ui.button><span class="text-xs text-muted">{{ $letter['nomination']['host'] }}</span>@endif
            <a href="{{ route('sessions.announcement.pdf', $session->id) }}" class="ms-auto text-sm font-bold text-link hover:underline"><x-ui.icon name="download" /> {{ __('ui.ann.download_pdf') }}</a>
        </div>
    </x-ui.card>
</div>
@endsection
