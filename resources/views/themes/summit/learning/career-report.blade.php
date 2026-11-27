@extends('themes.summit.layouts.app')
@section('title', __('ui.career.report_title'))
@section('content')
@php
    $show = fn ($n) => $n >= $min ? $n : '< '.$min;   // never a number for a small group
@endphp
<div class="container-page max-w-5xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.manage.group_lnd') => route('manage', 'lnd'), __('ui.career.report_title') => null]" />
    <div><h1 class="text-3xl font-bold text-heading">{{ __('ui.career.report_title') }}</h1><p class="mt-1 text-sm text-muted">{{ __('ui.career.report_intro', ['min' => $min]) }}</p></div>

    <div class="grid gap-4 sm:grid-cols-4">
        @foreach([[__('ui.career.goals_set'), $total], [__('ui.career.joined'), $joined], [__('ui.career.completed'), $completed], [__('ui.career.asked_no_path'), $demandTotal]] as [$label, $value])
            <x-ui.card><p class="text-sm text-muted">{{ $label }}</p><p class="text-3xl font-bold text-heading">{{ $show($value) }}</p></x-ui.card>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <x-ui.card class="space-y-2"><h2 class="font-bold text-heading">{{ __('ui.career.q_direction') }}</h2>
            <ul class="space-y-1 text-sm">@forelse($byDirection as $key => $n)<li class="flex justify-between"><span>{{ $key ? __('ui.career.dir_'.$key) : '—' }}</span><strong>{{ $show($n) }}</strong></li>@empty<li class="text-muted">—</li>@endforelse</ul></x-ui.card>
        <x-ui.card class="space-y-2"><h2 class="font-bold text-heading">{{ __('ui.career.q_role_family') }}</h2>
            <ul class="space-y-1 text-sm">@forelse($byFamily as $key => $n)<li class="flex justify-between"><span>{{ $key ? __('ui.career.family_'.$key) : '—' }}</span><strong>{{ $show($n) }}</strong></li>@empty<li class="text-muted">—</li>@endforelse</ul></x-ui.card>
        <x-ui.card class="space-y-2"><h2 class="font-bold text-heading">{{ __('ui.career.top_areas') }}</h2>
            <ul class="space-y-1 text-sm">@forelse($byArea as $id => $n)<li class="flex justify-between"><span>{{ $areas->get($id)?->name() ?? '—' }}</span><strong>{{ $show($n) }}</strong></li>@empty<li class="text-muted">—</li>@endforelse</ul></x-ui.card>
    </div>

    <x-ui.card class="space-y-2">
        <h2 class="text-lg font-bold text-heading"><x-ui.icon name="exclamation-circle" /> {{ __('ui.career.gaps_title') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.career.gaps_hint') }}</p>
        <ul class="space-y-1 text-sm">
            @forelse($gaps as $id => $row)
                <li class="flex flex-wrap items-center justify-between gap-2"><span class="font-bold">{{ $areas->get((int) $id)?->name() ?? '—' }}</span>
                    <span>@if(! $row['covered'])<x-ui.badge variant="danger">{{ __('ui.career.no_path_covers') }}</x-ui.badge> @endif <strong>{{ $show($row['n']) }}</strong></span></li>
            @empty
                <li class="text-muted">{{ __('ui.career.no_gaps') }}</li>
            @endforelse
        </ul>
        <x-ui.button :href="route('learning.skills')" size="sm" variant="outline" icon="tags">{{ __('ui.career.skills_title') }}</x-ui.button>
    </x-ui.card>
</div>
@endsection
