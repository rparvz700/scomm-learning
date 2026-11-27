@extends('themes.summit.layouts.app')
@section('title', __('ui.studio.import'))
@php($mode = $mode ?? 'new')
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.studio.import') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.studio.import') }}</h1>

    @if($report)
        @if($report['ok'])
            <x-ui.card class="space-y-4">
                @if($mode === 'update')
                    <x-ui.alert type="success">{{ __('ui.studio.update_preview_ok', ['course' => $report['course_title'] ?? '']) }}</x-ui.alert>
                    @if(! empty($report['published']))<x-ui.alert type="warning">{{ __('ui.studio.update_live') }}</x-ui.alert>@endif
                    <dl class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">@foreach($report['counts'] as $k => $n)@if($n)<div class="rounded-md bg-surface-2 p-3"><dt class="text-xs text-muted">{{ __('ui.studio.upd_'.$k) }}</dt><dd class="text-2xl font-bold">{{ $n }}</dd></div>@endif @endforeach</dl>
                    @if(! empty($remove))<x-ui.alert type="danger">{{ __('ui.studio.update_remove_warn') }}</x-ui.alert>@endif
                    <p class="text-sm text-muted">{{ __('ui.studio.update_backup') }}</p>
                @else
                    <x-ui.alert type="success">{{ __('ui.studio.preview_ok') }}</x-ui.alert>
                    <dl class="grid grid-cols-2 gap-3 text-center sm:grid-cols-5">@foreach($report['counts'] as $k => $n)<div class="rounded-md bg-surface-2 p-3"><dt class="text-xs text-muted">{{ __('ui.studio.count_'.$k) }}</dt><dd class="text-2xl font-bold">{{ $n }}</dd></div>@endforeach</dl>
                @endif
                @foreach($report['warnings'] as $w)<x-ui.alert type="warning">{{ $w }}</x-ui.alert>@endforeach
                <form method="POST" action="{{ route($mode === 'update' ? 'studio.update.confirm' : 'studio.import.confirm') }}" class="flex gap-2">@csrf
                    <x-ui.button type="submit">{{ $mode === 'update' ? __('ui.studio.update_now') : __('ui.studio.import_now') }}</x-ui.button><x-ui.button :href="route('studio.import')" variant="ghost">{{ __('ui.common.cancel') }}</x-ui.button></form>
            </x-ui.card>
        @else
            <x-ui.card class="space-y-3"><x-ui.alert type="danger">{{ __('ui.studio.preview_bad') }}</x-ui.alert>
                <ul class="space-y-1 text-sm">@foreach($report['errors'] as $path => $messages)@foreach($messages as $m)<li><code class="text-xs">{{ $path }}</code> {{ $m }}</li>@endforeach @endforeach</ul>
                <x-ui.button :href="route('studio.import')" variant="outline" size="sm">{{ __('ui.common.back') }}</x-ui.button></x-ui.card>
        @endif
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.from_file') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.studio.from_file_hint') }}</p>
                <form method="POST" action="{{ route('studio.import.preview') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                    <x-ui.field name="file" :label="__('ui.studio.bundle_file')"><input type="file" id="file" name="file" accept=".zip,.json,application/zip,application/json" required class="block w-full text-sm"></x-ui.field>
                    <x-ui.button type="submit">{{ __('ui.studio.preview') }}</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card class="space-y-3" id="update">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.update_title') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.studio.update_hint') }}</p>
                <form method="POST" action="{{ route('studio.update.preview') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                    <x-ui.field name="file_update" :label="__('ui.studio.bundle_file')"><input type="file" id="file_update" name="file" accept=".zip,.json,application/zip,application/json" required class="block w-full text-sm"></x-ui.field>
                    <x-ui.checkbox name="remove_missing" value="1" :label="__('ui.studio.update_remove')" />
                    <x-ui.button type="submit" variant="outline">{{ __('ui.studio.preview_changes') }}</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <section class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.from_template') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @forelse($templates as $t)
                    <x-ui.card class="flex flex-col gap-2"><h3 class="font-bold text-heading">{{ $t->name }}</h3><p class="flex-1 text-sm text-muted">{{ $t->description }}</p>
                        <form method="POST" action="{{ route('studio.templates.use', $t->id) }}">@csrf<x-ui.button type="submit" size="sm">{{ __('ui.studio.use_template') }}</x-ui.button></form></x-ui.card>
                @empty
                    <p class="text-sm text-muted">{{ __('ui.my.empty') }}</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection