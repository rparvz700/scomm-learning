@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.discussions'))
@php($discussions = $auth_user->instructor_discussions()->with('course', 'content')->orderBy('replied')->orderByDesc('updated_at')->paginate(20))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.inst.discussions') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.discussions') }}</h1>
    @forelse($discussions as $d)
        <x-ui.card class="{{ $d->replied ? '' : 'border-s-4 !border-s-warning' }}"><p class="text-xs text-muted">{{ $d->user->name }} · {{ $d->created_at->diffForHumans() }} · {{ $d->course?->title }} → {{ $d->content?->title }}</p>
            <h2 class="mt-1 text-lg font-bold"><a class="text-heading hover:underline" href="{{ route('discussion_reply', $d->id) }}">{{ $d->title }}</a> @if($d->replied)<x-ui.badge variant="success">{{ __('ui.player.answered') }}</x-ui.badge>@endif</h2></x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icon="comments" :title="__('ui.my.empty')" /></x-ui.card>
    @endforelse
    {{ $discussions->links() }}
</div>
@endsection
