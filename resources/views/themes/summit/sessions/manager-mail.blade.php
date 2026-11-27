@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.manager_mail'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.sessions.manager_mail') => null]" />
    <div><h1 class="text-2xl font-bold text-heading">{{ __('ui.sessions.manager_mail') }}</h1><p class="text-sm text-muted">{{ __('ui.sessions.manager_mail_intro') }}</p></div>
    <x-ui.alert :type="$mode === 'live' ? 'warning' : 'info'">{{ __('ui.sessions.mail_mode_'.$mode) }}</x-ui.alert>

    <x-ui.card>
        <form method="post" action="{{ route('sessions.manager_mail.compile') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm font-bold text-ink">{{ __('ui.sessions.rf_month') }}<input type="month" name="month" value="{{ old('month', $nextMonth) }}" required class="mt-1 block h-10 rounded-sm border border-line bg-surface px-3 text-sm font-normal"></label>
            <x-ui.button type="submit" size="sm">{{ __('ui.sessions.mail_compile') }}</x-ui.button>
        </form>
        @error('month')<p class="mt-2 text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
    </x-ui.card>

    <x-ui.card class="space-y-2">
        <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.mail_batches') }}</h2>
        @forelse($batches as $batch)
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line py-2 text-sm first:border-0">
                <a href="{{ route('sessions.manager_mail.show', $batch->id) }}" class="font-bold text-link hover:underline">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $batch->month.'-01')->translatedFormat('F Y') }}</a>
                <span class="text-muted">{{ __('ui.sessions.mail_n_managers', ['sent' => $batch->sent_count, 'total' => $batch->messages_count]) }}</span>
                <x-ui.badge :variant="$batch->status === 'sent' ? 'success' : ($batch->status === 'draft' ? 'info' : 'neutral')">{{ __('ui.sessions.mail_status_'.$batch->status) }}</x-ui.badge>
            </div>
        @empty
            <p class="text-sm text-muted">{{ __('ui.sessions.mail_none') }}</p>
        @endforelse
    </x-ui.card>

    <x-ui.card class="space-y-3">
        <div><h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.mail_exclusions') }}</h2><p class="text-xs text-muted">{{ __('ui.sessions.mail_exclusions_hint') }}</p></div>
        <form method="post" action="{{ route('sessions.manager_mail.exclusions.store') }}" class="grid gap-3 sm:grid-cols-[2fr_2fr_auto] sm:items-end">
            @csrf
            <x-ui.field :label="__('ui.sessions.tr_email')" name="email" required><x-ui.input type="email" name="email" :value="old('email')" required /></x-ui.field>
            <x-ui.field :label="__('ui.sessions.mail_reason')" name="reason"><x-ui.input name="reason" :value="old('reason')" /></x-ui.field>
            <x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.sessions.tr_add') }}</x-ui.button>
        </form>
        @foreach($exclusions as $row)
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2 text-sm">
                <span @class(['text-ink', 'line-through opacity-60' => ! $row->active])>{{ $row->email }}<span class="block text-xs text-muted">{{ $row->reason }}</span></span>
                <span class="flex gap-3">
                    <form method="post" action="{{ route('sessions.manager_mail.exclusions.toggle', $row->id) }}">@csrf<button class="cursor-pointer text-link hover:underline">{{ $row->active ? __('ui.sessions.tr_active') : __('ui.sessions.tr_inactive') }} · {{ __('ui.sessions.tr_toggle') }}</button></form>
                    <form method="post" action="{{ route('sessions.manager_mail.exclusions.destroy', $row->id) }}" onsubmit="return confirm(@js(__('ui.sessions.remove_confirm_item')))">@csrf @method('DELETE')<button class="cursor-pointer text-danger-text hover:underline">{{ __('ui.sessions.remove') }}</button></form>
                </span>
            </div>
        @endforeach
    </x-ui.card>
</div>
@endsection
