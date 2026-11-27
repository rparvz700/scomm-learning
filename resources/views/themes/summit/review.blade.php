@extends('themes.summit.layouts.app')
@section('title', $title)
@section('content')
<div class="container-page max-w-3xl space-y-4 py-8">
    <x-ui.card class="space-y-2">
        <p class="flex items-center gap-2 text-sm"><x-ui.avatar :name="$review->user?->name ?? '?'" size="sm" /><strong>{{ $review->user?->name }}</strong><x-ui.rating :value="$review->rating" /><span class="text-xs text-muted">{{ $review->created_at?->diffForHumans() }}</span></p>
        <h1 class="text-xl font-bold text-heading">@if($review->course)<a class="hover:underline" href="{{ route('course', $review->course->slug) }}">{{ $review->course->title }}</a>@endif</h1>
        @if($review->review)<div class="prose-lite text-sm">{!! nl2br(clean_html($review->review)) !!}</div>@endif
    </x-ui.card>
</div>
@endsection
