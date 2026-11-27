@extends('themes.summit.layouts.app')
@section('title', $title)
@section('content')
<div class="container-page max-w-3xl space-y-4 py-8">
    <h1 class="text-3xl font-bold text-heading">{{ $title }}</h1>
    @if($post->type === 'post')<p class="text-sm text-muted">{{ $post->created_at?->translatedFormat('j F Y') }}</p>@endif
    @if($post->feature_image)<img src="{{ $post->thumbnail_url->image_lg }}" alt="" class="w-full rounded-md">@endif
    <div class="prose-lite leading-relaxed">{!! clean_html($post->post_content) !!}</div>
</div>
@endsection
