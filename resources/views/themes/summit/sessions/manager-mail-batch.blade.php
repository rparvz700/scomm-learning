@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.manager_mail'))
@section('content')
@php($pending = $batch->messages->where('status', 'pending')->count())
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.manager_mail') => route('sessions.manager_mail'), \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $batch->month.'-01')->translatedFormat('F Y') => null]" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-heading">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $batch->month.'-01')->translatedFormat('F Y') }} <x-ui.badge :variant="$batch->status === 'sent' ? 'success' : 'info'">{{ __('ui.sessions.mail_status_'.$batch->status) }}</x-ui.badge></h1>
        @if($batch->status === 'draft')
            <div class="flex gap-2">
                <form method="post" action="{{ route('sessions.manager_mail.discard', $batch->id) }}">@csrf<x-ui.button type="submit" variant="outline" size="sm">{{ __('ui.sessions.mail_discard') }}</x-ui.button></form>
                @if($pending)<form method="post" action="{{ route('sessions.manager_mail.send', $batch->id) }}" onsubmit="return confirm(@js(__('ui.sessions.mail_send_confirm', ['count' => $pending])))">@csrf<x-ui.button type="submit" size="sm" icon="paper-plane">{{ __('ui.sessions.mail_send', ['count' => $pending]) }}</x-ui.button></form>@endif
            </div>
        @endif
    </div>
    @if($batch->status === 'draft')<x-ui.alert :type="$mode === 'live' ? 'warning' : 'info'">{{ __('ui.sessions.mail_mode_'.$mode) }}</x-ui.alert>@endif
    @if($batch->messages->isEmpty())<x-ui.card><x-ui.empty-state icon="envelope" :title="__('ui.sessions.mail_empty')" /></x-ui.card>@endif

    @foreach($batch->messages as $message)
        <x-ui.card class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-bold text-heading">{{ $message->name }} <span class="text-sm font-normal text-muted">{{ $message->email }}</span></p>
                <x-ui.badge :variant="['sent' => 'success', 'pending' => 'info', 'failed' => 'danger'][$message->status] ?? 'neutral'">{{ __('ui.sessions.mail_msg_'.$message->status) }}@if($message->note && $message->status === 'skipped') · {{ __('ui.sessions.mail_note_'.$message->note) }}@endif</x-ui.badge>
            </div>
            @foreach($message->items as $item)
                <p class="text-sm"><span class="font-bold text-ink">{{ $item['title'] }}</span> <span class="text-muted">· {{ $item['dates'] }}@if(! empty($item['location'])) · {{ $item['location'] }}@endif</span><br><span class="text-muted">{{ implode(', ', $item['people']) }}</span></p>
            @endforeach
            @if($message->status === 'failed')<p class="text-xs text-danger-text">{{ $message->note }}</p>@endif
        </x-ui.card>
    @endforeach
</div>
@endsection
