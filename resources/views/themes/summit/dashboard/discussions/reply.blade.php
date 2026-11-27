@extends('themes.summit.layouts.app')
@section('title', $discussion->title)
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.discussions') => route('instructor_discussions'), $discussion->title => null]" />
    <x-ui.card class="space-y-2"><p class="text-xs text-muted">{{ $discussion->user->name }} · {{ $discussion->created_at->diffForHumans() }}</p><h1 class="text-2xl font-bold text-heading">{{ $discussion->title }}</h1><div class="prose-lite text-sm">{!! clean_html($discussion->message) !!}</div></x-ui.card>
    @foreach($discussion->replies as $r)<x-ui.card class="ms-6"><p class="text-xs text-muted">{{ $r->user->name }} · {{ $r->created_at->diffForHumans() }}</p><div class="prose-lite text-sm">{!! clean_html($r->message) !!}</div></x-ui.card>@endforeach
    <x-ui.card><form method="POST" action="" class="space-y-3">@csrf
        <x-ui.field name="message" :label="__('ui.inst.reply')" required><x-ui.textarea name="message" rows="5" required /></x-ui.field>
        <x-ui.button type="submit">{{ __('ui.inst.reply') }}</x-ui.button></form></x-ui.card>
</div>
@endsection
