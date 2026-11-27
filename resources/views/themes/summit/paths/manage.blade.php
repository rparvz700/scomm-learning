@extends('themes.summit.layouts.app')
@section('title', __('ui.paths.manage'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.paths.manage') }}</h1>
    <x-ui.card class="space-y-3">
        <form method="POST" action="{{ route('learning.paths.store') }}" class="grid gap-3 sm:grid-cols-2">@csrf
            <x-ui.field name="title" :label="__('ui.paths.name')" required><x-ui.input name="title" required /></x-ui.field>
            <x-ui.field name="company" :label="__('ui.org.company')"><x-ui.select name="company"><option value="all">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="description" :label="__('ui.studio.description')" class="sm:col-span-2"><x-ui.input name="description" /></x-ui.field>
            <div><x-ui.button type="submit" icon="plus">{{ __('ui.paths.create') }}</x-ui.button></div>
        </form>
    </x-ui.card>
    <ul class="divide-y divide-line overflow-hidden rounded-md border border-line bg-surface">
        @forelse($paths as $path)
            <li class="flex items-center justify-between gap-3 px-4 py-3"><a class="font-bold text-link hover:underline" href="{{ route('learning.paths.edit', $path->id) }}">{{ $path->title }}</a><x-ui.badge :variant="$path->status === 'published' ? 'success' : 'neutral'">{{ __('ui.paths.status_'.$path->status) }}</x-ui.badge></li>
        @empty
            <li class="px-4 py-3 text-muted">{{ __('ui.paths.none') }}</li>
        @endforelse
    </ul>
</div>
@endsection
