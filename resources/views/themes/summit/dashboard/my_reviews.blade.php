@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.my_reviews'))
@php($reviews = $auth_user->reviews()->with('course')->orderByDesc('created_at')->get())
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.my_reviews') }}</h1>
    @forelse($reviews as $r)
        <x-ui.card class="space-y-1"><h2 class="font-bold text-heading"><a class="hover:underline" href="{{ $r->course ? route('course', $r->course->slug) : '#' }}">{{ $r->course?->title }}</a></h2><p class="flex items-center gap-2 text-xs text-muted"><x-ui.rating :value="$r->rating" /> {{ $r->created_at->diffForHumans() }}</p>@if($r->review)<div class="prose-lite text-sm">{!! nl2br(clean_html($r->review)) !!}</div>@endif</x-ui.card>
    @empty<x-ui.card><x-ui.empty-state icon="star" :title="__('ui.my.empty')" /></x-ui.card>@endforelse
</div>
@endsection
