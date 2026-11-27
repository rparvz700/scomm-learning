@extends('themes.summit.layouts.app')
@section('title', __('ui.studio.reviews'))
@section('content')
<div class="container-page space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.studio.reviews') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.studio.reviews') }}</h1>
    @forelse($courses as $course)
        @php($f = $findings[$course->id])
        <x-ui.card class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2"><div><h2 class="text-lg font-bold text-heading"><a href="{{ route('course', $course->slug) }}" class="hover:underline">{{ $course->title }}</a></h2>
                <p class="text-xs text-muted">{{ $authors[$course->user_id] ?? '' }} · {{ __('ui.course.updated', ['date' => $course->updated_at?->translatedFormat('j M Y')]) }}</p></div>
                <x-ui.button :href="route('studio.course', $course->id)" variant="ghost" size="sm">{{ __('ui.studio.open_hub') }}</x-ui.button></div>
            @if($f)<ul class="space-y-1 text-sm">@foreach($f as $x)<li class="flex gap-2"><x-ui.badge :variant="$x['level'] === 'error' ? 'danger' : 'warning'">{{ __('ui.studio.level_'.$x['level']) }}</x-ui.badge>{{ __('ui.studio.readiness_msg.'.$x['code'], $x['params']) }}</li>@endforeach</ul>
            @else<x-ui.alert type="success">{{ __('ui.studio.ready') }}</x-ui.alert>@endif
            <div class="flex flex-wrap items-start gap-3">
                <form method="POST" action="{{ route('learning.reviews.approve', $course->id) }}">@csrf<x-ui.button type="submit" icon="check">{{ __('ui.studio.approve') }}</x-ui.button></form>
                <form method="POST" action="{{ route('learning.reviews.reject', $course->id) }}" class="flex flex-1 gap-2">@csrf
                    <x-ui.input name="reason" :placeholder="__('ui.studio.reason')" required maxlength="1000" class="min-w-48 flex-1" /><x-ui.button type="submit" variant="outline">{{ __('ui.studio.send_back') }}</x-ui.button></form>
            </div>
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icon="clipboard-check" :title="__('ui.studio.no_reviews')" /></x-ui.card>
    @endforelse
</div>
@endsection
