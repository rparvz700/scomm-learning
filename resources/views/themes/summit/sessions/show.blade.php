@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
@php($total = $session->days->count())
@php($done = count($attended))
<div class="container-page space-y-6 py-6">
    @if($manager)
        @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'view'])
    @else
        <x-ui.breadcrumb :items="[__('ui.nav.my_learning') => route('enrolled_courses', ['tab' => 'sessions']), $session->title => null]" />
    @endif

    <div class="space-y-2">
        @unless($manager)<h1 class="text-3xl font-bold text-heading">{{ $session->title }}</h1>@endunless
        <p class="flex flex-wrap gap-1">
            <x-ui.badge variant="info">{{ __('ui.sessions.mode_'.$session->mode) }}</x-ui.badge>
            @if($session->focus)<x-ui.badge>{{ $session->focus }}</x-ui.badge>@endif
            @if($enrolled)<x-ui.badge variant="success">{{ __('ui.sessions.enrolled') }}</x-ui.badge>@endif
            @if($session->status === 'cancelled')<x-ui.badge variant="danger">{{ __('ui.sessions.cancelled') }}</x-ui.badge>@endif
            @if($session->status === 'draft')<x-ui.badge>{{ __('ui.sessions.draft') }}</x-ui.badge>@endif
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if($session->description || $session->outline || $session->summary)
                <x-ui.card class="space-y-4">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.about') }}</h2>
                    @foreach(['description' => null, 'outline' => 'outline', 'summary' => 'summary'] as $field => $label)
                        @if($session->{$field})
                            <div>
                                @if($label)<h3 class="text-sm font-bold text-heading">{{ __('ui.sessions.'.$label) }}</h3>@endif
                                <div class="whitespace-pre-line text-sm text-ink">{{ strip_tags($session->{$field}) }}</div>
                            </div>
                        @endif
                    @endforeach
                </x-ui.card>
            @endif

            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.agenda') }}</h2>
                @if($session->days->isEmpty())
                    <p class="text-sm text-muted">{{ __('ui.sessions.no_days') }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach($session->days as $day)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                                <span class="font-bold text-ink">{{ $day->date->translatedFormat('l, j F Y') }}
                                    @if($day->starts_at)<span class="font-normal text-muted"> · {{ substr($day->starts_at, 0, 5) }}@if($day->ends_at)–{{ substr($day->ends_at, 0, 5) }}@endif</span>@endif</span>
                                @if($enrolled)
                                    @if(isset($attended[$day->id]))<x-ui.badge variant="success" icon="check">{{ __('ui.sessions.day_attended') }}</x-ui.badge>
                                    @elseif($day->date->isFuture() || $day->date->isToday())<x-ui.badge variant="info">{{ __('ui.sessions.day_upcoming') }}</x-ui.badge>
                                    @else<x-ui.badge>{{ __('ui.sessions.day_missed') }}</x-ui.badge>@endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            @if($roster)
                <x-ui.card class="space-y-3">
                    <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.roster') }} <span class="text-sm font-normal text-muted">({{ trans_choice('ui.sessions.participants_n', $roster->count(), ['count' => $roster->count()]) }})</span></h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="border-b border-line text-xs uppercase text-muted"><th class="py-2 pe-3">{{ __('ui.sessions.col_name') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.col_company') }}</th><th class="py-2">{{ __('ui.sessions.col_days') }}</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                @foreach($roster as $participant)
                                    <tr><td class="py-2 pe-3 text-ink">{{ $participant->user->name }}</td><td class="py-2 pe-3 text-muted">{{ $participant->company ? strtoupper($participant->company) : '—' }}</td><td class="py-2">{{ $dayCounts[$participant->user_id] ?? 0 }}@if($total) / {{ $total }}@endif</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif
        </div>

        <aside class="space-y-4">
            <x-ui.card class="space-y-3 text-sm">
                <p><span class="font-bold text-heading">{{ __('ui.sessions.when') }}:</span> {{ $session->starts_at?->translatedFormat('j M Y, g:i A') ?? __('ui.sessions.no_date') }}@if($session->ends_at) – {{ $session->ends_at->translatedFormat($session->ends_at->isSameDay($session->starts_at) ? 'g:i A' : 'j M Y, g:i A') }}@endif</p>
                @if($session->location)<p><span class="font-bold text-heading">{{ __('ui.sessions.location') }}:</span> {{ $session->location }}</p>@endif
                @if($session->trainer || $session->trainer_name)<p><span class="font-bold text-heading">{{ __('ui.sessions.trainer') }}:</span> {{ $session->trainer?->name ?? $session->trainer_name }}@if($session->trainer?->institute) · {{ $session->trainer->institute }}@endif</p>@endif
                @if($session->batch_no)<p><span class="font-bold text-heading">{{ __('ui.sessions.batch') }}:</span> {{ $session->batch_no }}</p>@endif
            </x-ui.card>

            @foreach($survey as $kind => $state)
                @continue($state === 'closed')
                <x-ui.card class="space-y-2">
                    <h2 class="text-sm font-bold text-heading">{{ $kind === 'team' ? __('ui.sessions.team_survey_title') : __('ui.sessions.survey_title') }}</h2>
                    <x-ui.badge :variant="$state === 'open' ? 'info' : ($state === 'done' ? 'success' : 'neutral')">{{ __('ui.sessions.survey_state_'.$state) }}</x-ui.badge>
                    @if(in_array($state, ['open', 'done']))<div><x-ui.button :href="route($kind === 'team' ? 'sessions.team_survey' : 'sessions.survey', $session->id)" size="sm" :variant="$state === 'open' ? 'primary' : 'outline'">{{ $state === 'open' ? ($kind === 'team' ? __('ui.sessions.take_team_survey') : __('ui.sessions.take_survey')) : __('ui.sessions.survey_view') }}</x-ui.button></div>@endif
                </x-ui.card>
            @endforeach

            @if($enrolled && $todayDay && $session->status === 'published')
                <x-ui.card class="space-y-2">
                    <h2 class="text-sm font-bold text-heading">{{ __('ui.sessions.checkin_title') }}</h2>
                    @if(isset($attended[$todayDay->id]))
                        <p class="text-sm font-bold text-success-text">{{ __('ui.sessions.checkin_done') }}</p>
                    @else
                        <p class="text-xs text-muted">{{ __('ui.sessions.checkin_hint') }}</p>
                        <form method="post" action="{{ route('sessions.check_in', $session->id) }}" class="flex gap-2">
                            @csrf
                            <input name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required aria-label="PIN" class="h-11 w-full rounded-sm border border-line bg-surface px-3 text-center text-xl font-bold tracking-[0.4em] text-ink">
                            <x-ui.button type="submit">{{ __('ui.sessions.check_in') }}</x-ui.button>
                        </form>
                        @error('pin')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
                    @endif
                </x-ui.card>
            @endif

            @if($enrolled && $total)
                <x-ui.card class="space-y-2">
                    <h2 class="text-sm font-bold text-heading">{{ __('ui.sessions.my_progress') }}</h2>
                    <x-ui.progress :value="(int) floor($done * 100 / $total)" />
                    <p class="text-xs text-muted">{{ __('ui.sessions.days_of', ['done' => $done, 'total' => $total]) }}</p>
                    @if($done >= $total)<p class="text-sm font-bold text-success-text">{{ __('ui.sessions.completed') }}</p>@endif
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
@endsection
