@extends('themes.summit.layouts.app')
@section('title', __('ui.learning.team_title'))
@section('content')
<div class="container-page space-y-6 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.learning.team_title') }}</h1>
    @if($members->isEmpty())
        <x-ui.card><x-ui.empty-state icon="users" :title="__('ui.learning.no_team')" /></x-ui.card>
    @endif
    @foreach($members as $member)
        @php($rows = $records->get($member->id, collect()))
        <x-ui.card class="space-y-3">
            @if($goal = $goals->get($member->id))<p class="rounded-md bg-surface-2 px-3 py-2 text-sm"><x-ui.icon name="bullseye" /> <strong>{{ __('ui.career.shared_goal') }}:</strong> {{ __('ui.career.dir_'.$goal->direction) }}@if($goal->path) · {{ $goal->path->title }}@endif</p>@endif
            <div class="flex items-center gap-3"><x-ui.avatar :name="$member->name" /><div><p class="font-bold text-heading">{{ $member->name }}</p><p class="text-xs text-muted">{{ $member->designation?->name }} {{ $member->department?->name }}</p></div>
                @if($member->show_achievements !== false)<span class="ms-auto text-xs text-muted" title="{{ __('ui.ov.team_points') }}"><x-ui.icon name="award" /> {{ __('ui.ach_levels.'.\App\Services\Achievements\Catalogue::level((int) ($points[$member->id] ?? 0))['key']) }} · {{ (int) ($points[$member->id] ?? 0) }} {{ __('ui.ov.team_points') }} · {{ (int) ($badges[$member->id] ?? 0) }} {{ __('ui.ov.team_badges') }}</span>@endif
                <span class="ms-auto text-sm text-muted">{{ $rows->where('status', 'completed')->count() }}/{{ $rows->count() }} {{ __('ui.status.completed') }}</span></div>
            <ul class="divide-y divide-line-2 text-sm">
                @forelse($rows as $r)
                    @php($d = $r->assignment_id ? ($due[$r->assignment_id] ?? null) : null)
                    @php($late = $d && $r->status !== 'completed' && \Carbon\Carbon::parse($d)->endOfDay()->isPast())
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2"><span>{{ $items[$r->learning_item_id] ?? '' }}</span>
                        <span class="flex items-center gap-2">@if($d)<span class="text-xs text-muted">{{ \Carbon\Carbon::parse($d)->translatedFormat('j M Y') }}</span>@endif
                            @if($late)<x-ui.badge variant="danger">{{ __('ui.status.overdue') }}</x-ui.badge>@else<x-ui.badge variant="{{ $r->status === 'completed' ? 'success' : 'neutral' }}">{{ __('ui.status.'.$r->status) }}</x-ui.badge>@endif</span></li>
                @empty
                    <li class="py-2 text-muted">{{ __('ui.my.empty') }}</li>
                @endforelse
            </ul>
        </x-ui.card>
    @endforeach
</div>
@endsection
