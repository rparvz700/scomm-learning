@extends('themes.summit.layouts.app')
@section('title', $title)
@section('content')
<div class="container-page max-w-4xl space-y-4 py-8">
    <h1 class="text-3xl font-bold text-heading">{{ $title }}</h1>
    @forelse($posts as $post)
        <x-ui.card><h2 class="text-xl font-bold"><a class="text-heading hover:underline" href="{{ route('post', $post->slug) }}">{{ $post->title }}</a></h2><p class="text-xs text-muted">{{ $post->created_at?->translatedFormat('j F Y') }}</p><p class="mt-2 text-sm">{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->post_content), 220) }}</p></x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icon="newspaper" :title="__('ui.my.empty')" /></x-ui.card>
    @endforelse
    {{ $posts->links() }}
</div>
@endsection
