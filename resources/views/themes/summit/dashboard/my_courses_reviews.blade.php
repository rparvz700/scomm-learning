@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.course_reviews'))
@php($reviews = $auth_user->get_reviews()->where('reviews.review_id', 0)->with('course', 'user')->orderByDesc('created_at')->paginate(20))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.inst.course_reviews') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.course_reviews') }}</h1>
    @forelse($reviews as $r)
        <x-ui.card class="space-y-1"><p class="flex items-center gap-2 text-sm"><x-ui.avatar :name="$r->user->name" size="sm" /><strong>{{ $r->user->name }}</strong><x-ui.rating :value="$r->rating" /><span class="text-xs text-muted">{{ $r->created_at->diffForHumans() }}</span></p>
            <h2 class="font-bold text-heading">{{ $r->course?->title }}</h2>@if($r->review)<div class="prose-lite text-sm">{!! nl2br(clean_html($r->review)) !!}</div>@endif</x-ui.card>
    @empty<x-ui.card><x-ui.empty-state icon="star" :title="__('ui.my.empty')" /></x-ui.card>@endforelse
    {{ $reviews->links() }}
</div>
@endsection
