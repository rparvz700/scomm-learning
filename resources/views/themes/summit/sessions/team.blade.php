@extends('themes.summit.layouts.app')
@section('title', __('ui.ann.team_title'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.ann.nav_label') }}</h1>
    @include('themes.summit.sessions._sessions-nav', ['current' => 'team'])
    @php($isYear = $view === 'year')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">{{ __('ui.ann.team_intro') }}</p>
        <div class="flex flex-wrap items-center gap-3 text-sm font-bold">
            <div class="inline-flex overflow-hidden rounded-sm border border-line" role="group" aria-label="{{ __('ui.ann.view_toggle') }}">
                <a href="{{ route('sessions.team', ['month' => $month->format('Y-m')]) }}" @if(! $isYear) aria-current="true" @endif class="px-3 py-1.5 {{ $isYear ? 'text-muted hover:bg-surface-2' : 'bg-brand text-on-brand' }}"><x-ui.icon name="calendar-day" /> {{ __('ui.ann.view_month') }}</a>
                <a href="{{ route('sessions.team', ['view' => 'year', 'year' => $year]) }}" @if($isYear) aria-current="true" @endif class="px-3 py-1.5 {{ $isYear ? 'bg-brand text-on-brand' : 'text-muted hover:bg-surface-2' }}"><x-ui.icon name="calendar" /> {{ __('ui.ann.view_year') }}</a>
            </div>
            @if($isYear)
                <a href="{{ route('sessions.team', ['view' => 'year', 'year' => $year - 1]) }}" class="rounded-sm border border-line px-3 py-1.5 hover:bg-surface-2" aria-label="{{ __('ui.common.previous') }}"><x-ui.icon name="angle-left" class="rtl:rotate-180" /></a>
                <span class="min-w-16 text-center text-heading">{{ $year }}</span>
                <a href="{{ route('sessions.team', ['view' => 'year', 'year' => $year + 1]) }}" class="rounded-sm border border-line px-3 py-1.5 hover:bg-surface-2" aria-label="{{ __('ui.common.next') }}"><x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>
            @else
                <a href="{{ route('sessions.team', ['month' => $prev]) }}" class="rounded-sm border border-line px-3 py-1.5 hover:bg-surface-2" aria-label="{{ __('ui.common.previous') }}"><x-ui.icon name="angle-left" class="rtl:rotate-180" /></a>
                <span class="min-w-32 text-center text-heading">{{ $month->translatedFormat('F Y') }}</span>
                <a href="{{ route('sessions.team', ['month' => $next]) }}" class="rounded-sm border border-line px-3 py-1.5 hover:bg-surface-2" aria-label="{{ __('ui.common.next') }}"><x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>
            @endif
        </div>
    </div>
    @if($team->isEmpty())
        <x-ui.card><x-ui.empty-state icon="users" :title="__('ui.ann.team_none')" /></x-ui.card>
    @elseif($isYear)
        @include('themes.summit.sessions._team-year', ['calendar' => $calendar, 'year' => $year])
    @elseif($rows->isEmpty())
        <x-ui.card><x-ui.empty-state icon="calendar-alt" :title="__('ui.ann.team_empty')" /></x-ui.card>
    @else
        <div class="space-y-3">
            @foreach($rows as $row)
                @php($s = $row['session'])
                <x-ui.card class="space-y-2">
                    <div class="flex flex-wrap items-baseline justify-between gap-2"><h2 class="text-lg font-bold text-heading">{{ $s->title }}</h2><span class="text-sm text-muted">{{ $s->starts_at?->translatedFormat('j M') }}@if($s->ends_at && ! $s->ends_at->isSameDay($s->starts_at)) – {{ $s->ends_at->translatedFormat('j M Y') }}@else {{ $s->starts_at?->translatedFormat('Y') }}@endif @if($s->location) · {{ $s->location }}@endif</span></div>
                    @if($s->days->isNotEmpty())<p class="text-xs text-muted">@foreach($s->days as $day){{ $day->date->translatedFormat('D j M') }}@if($day->starts_at) {{ substr($day->starts_at, 0, 5) }}@endif @if(! $loop->last)· @endif @endforeach</p>@endif
                    <p class="flex flex-wrap gap-1.5">@foreach($row['people'] as $p)<x-ui.badge variant="success" icon="user">{{ $p->name }}</x-ui.badge>@endforeach</p>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
@endsection
