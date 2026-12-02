@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.title'))
@section('content')
@php
    $keep = array_filter(['mine' => $manager && $mineOnly ? 1 : null]);
    $any = collect($byDate)->isNotEmpty();
    $title = match ($view) {
        'year' => $anchorStart->format('Y'),
        'quarter' => __('ui.sessions.cal_quarter', ['q' => $anchorStart->quarter, 'year' => $anchorStart->format('Y')]).' · '.$months->first()->translatedFormat('M').'–'.$months->last()->translatedFormat('M'),
        default => $month->translatedFormat('F Y'),
    };
    $nav = fn (string $m, ?string $v = null) => route('sessions.calendar', ['view' => $v ?? $view, 'month' => $m] + $keep);
@endphp
<div class="container-page space-y-4 py-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.sessions.title') }}</h1>
        <div class="flex flex-wrap items-center gap-2">
            @include('themes.summit.sessions._view-toggle', ['active' => 'calendar', 'query' => $keep])
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $nav($prev) }}" class="rounded-sm border border-line p-2 hover:bg-surface-alt" aria-label="{{ __('ui.sessions.cal_prev_'.$view) }}"><x-ui.icon name="angle-left" class="rtl:rotate-180" /></a>
            <h2 class="min-w-40 text-center text-xl font-bold text-heading" aria-live="polite">{{ $title }}</h2>
            <a href="{{ $nav($next) }}" class="rounded-sm border border-line p-2 hover:bg-surface-alt" aria-label="{{ __('ui.sessions.cal_next_'.$view) }}"><x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>
            <a href="{{ $nav($thisPeriod) }}" class="ms-2 text-sm font-bold text-link hover:underline">{{ __('ui.sessions.cal_this_'.$view) }}</a>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex gap-1 rounded-md border border-line p-1" role="group" aria-label="{{ __('ui.sessions.cal_scale') }}">
                @foreach(['month', 'quarter', 'year'] as $scale)
                    <a href="{{ $nav($month->format('Y-m'), $scale) }}" @class(['rounded-sm px-3 py-1.5 text-sm font-bold', 'bg-brand text-on-brand' => $view === $scale, 'text-ink hover:bg-surface-alt' => $view !== $scale]) @if($view === $scale) aria-current="true" @endif>{{ __('ui.sessions.scale_'.$scale) }}</a>
                @endforeach
            </div>
            @if($manager)
                <form method="get" class="flex items-center gap-2 text-sm"><input type="hidden" name="view" value="{{ $view }}"><input type="hidden" name="month" value="{{ $month->format('Y-m') }}"><label class="flex items-center gap-2"><input type="checkbox" name="mine" value="1" @checked($mineOnly) onchange="this.form.submit()"> {{ __('ui.sessions.only_mine') }}</label></form>
            @endif
        </div>
    </div>

    @if($view === 'month')
        {{-- desktop: a month grid --}}
        <div class="hidden overflow-hidden rounded-md border border-line md:block">
            <div class="grid grid-cols-7 border-b border-line bg-surface-alt text-center text-xs font-bold uppercase text-muted">
                @foreach($weeks[0] as $day)<div class="py-2">{{ $day->translatedFormat('D') }}</div>@endforeach
            </div>
            @foreach($weeks as $week)
                <div class="grid grid-cols-7 divide-x divide-line border-b border-line last:border-b-0 rtl:divide-x-reverse">
                    @foreach($week as $day)
                        @php($rows = $byDate[$day->toDateString()] ?? [])
                        <div x-data="{ all: false }" @class(['min-h-28 space-y-1 p-1.5', 'bg-surface-alt/60' => $day->month !== $month->month])>
                            <p @class(['text-xs font-bold', 'text-brand' => $day->isToday(), 'text-muted' => ! $day->isToday()])>{{ $day->format('j') }}</p>
                            @foreach(array_slice($rows, 0, 3) as $row)
                                @include('themes.summit.sessions._month-chip', ['row' => $row])
                            @endforeach
                            @if(count($rows) > 3)
                                {{-- the other sessions of the day slide open inside the same box --}}
                                <div class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" :class="all ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'" :aria-hidden="(!all).toString()">
                                    <div class="min-h-0 space-y-1 overflow-hidden" x-bind:inert="!all">
                                        @foreach(array_slice($rows, 3) as $row)
                                            @include('themes.summit.sessions._month-chip', ['row' => $row])
                                        @endforeach
                                    </div>
                                </div>
                                <button type="button" x-on:click="all = !all" :aria-expanded="all.toString()" class="cursor-pointer px-1 text-xs font-bold text-link hover:underline">
                                    <span x-show="!all">{{ __('ui.sessions.cal_more', ['count' => count($rows) - 3]) }}</span><span x-show="all" x-cloak>{{ __('ui.sessions.cal_less') }}</span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- phones: an agenda of the days that have sessions --}}
        <div class="space-y-3 md:hidden">
            @php($shown = collect($byDate)->filter(fn ($rows, $date) => str_starts_with($date, $month->format('Y-m')))->sortKeys())
            @forelse($shown as $date => $rows)
                <x-ui.card class="space-y-2">
                    <p class="text-sm font-bold text-heading">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, j F') }}</p>
                    @foreach($rows as $row)
                        <a href="{{ route('sessions.show', $row['session']->id) }}" @class(['block rounded-sm px-2 py-1.5 text-sm font-bold', \App\Support\Focus::css($row['session']->focus), 'line-through opacity-60' => $row['session']->status === 'cancelled'])>@if($row['time'])<span class="font-normal">{{ $row['time'] }}</span> @endif{{ $row['session']->title }}</a>
                    @endforeach
                </x-ui.card>
            @empty
                <x-ui.card><x-ui.empty-state icon="calendar-alt" :title="__('ui.sessions.cal_empty')" /></x-ui.card>
            @endforelse
        </div>
        @unless($any)<p class="hidden text-center text-sm text-muted md:block">{{ __('ui.sessions.cal_empty') }}</p>@endunless
    @elseif($view === 'quarter')
        {{-- a quarter: three small months, each with its sessions listed --}}
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($months as $m)
                @include('themes.summit.sessions._mini-month', ['monthStart' => $m, 'byDate' => $byDate, 'keep' => $keep, 'list' => true])
            @endforeach
        </div>
    @else
        {{-- a year: twelve small months; a day with sessions is marked, a click opens that month --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($months as $m)
                @include('themes.summit.sessions._mini-month', ['monthStart' => $m, 'byDate' => $byDate, 'keep' => $keep, 'list' => false])
            @endforeach
        </div>
        <p class="flex flex-wrap items-center gap-3 text-xs text-muted">
            <span class="inline-flex items-center gap-1"><span class="inline-block size-3 rounded-sm bg-info-bg"></span> {{ __('ui.sessions.cal_legend_one') }}</span>
            <span class="inline-flex items-center gap-1"><span class="inline-block size-3 rounded-sm bg-brand"></span> {{ __('ui.sessions.cal_legend_many') }}</span>
        </p>
    @endif
</div>
@endsection
