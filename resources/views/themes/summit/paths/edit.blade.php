@extends('themes.summit.layouts.app')
@section('title', $path->title)
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.paths.manage') => route('learning.paths'), $path->title => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $path->title }}</h1>
    <x-ui.card class="space-y-3">
        <form method="POST" action="{{ route('learning.paths.update', $path->id) }}" class="grid gap-3 sm:grid-cols-2">@csrf
            <x-ui.field name="title" :label="__('ui.paths.name')" required><x-ui.input name="title" :value="$path->title" required /></x-ui.field>
            <x-ui.field name="status" :label="__('ui.learning.status')"><x-ui.select name="status">@foreach(['draft', 'published', 'archived'] as $s)<option value="{{ $s }}" @selected($path->status === $s)>{{ __('ui.paths.status_'.$s) }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="company" :label="__('ui.org.company')"><x-ui.select name="company"><option value="all">—</option>@foreach($companies as $c)<option value="{{ $c->slug }}" @selected($path->company === $c->slug)>{{ $c->name }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="description" :label="__('ui.studio.description')"><x-ui.input name="description" :value="$path->description" /></x-ui.field>
            <fieldset class="space-y-3 rounded-md border border-line p-3 sm:col-span-2">
                <legend class="px-1 text-sm font-bold text-heading"><x-ui.icon name="bullseye" /> {{ __('ui.career.tags_title') }}</legend>
                <p class="text-xs text-muted">{{ __('ui.career.tags_hint') }}</p>
                <input type="hidden" name="career_tags" value="1">
                <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.career.areas') }}</p><div class="flex flex-wrap gap-x-4 gap-y-1">@foreach($skillAreas as $a)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="skill_areas[]" value="{{ $a->id }}" @checked(in_array($a->id, old('skill_areas', $tagged), false))> {{ $a->name() }}</label>@endforeach</div></div>
                <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.career.prepares') }}</p><div class="flex flex-wrap gap-x-4 gap-y-1">@foreach(config('career.directions') as $d)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="prepares_for[]" value="{{ $d }}" @checked(in_array($d, (array) old('prepares_for', $path->prepares_for), true))> {{ __('ui.career.dir_'.$d) }}</label>@endforeach</div></div>
                <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.career.role_families') }}</p><div class="flex flex-wrap gap-x-4 gap-y-1">@foreach(config('career.families') as $f)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="role_families[]" value="{{ $f }}" @checked(in_array($f, (array) old('role_families', $path->role_families), true))> {{ __('ui.career.family_'.$f) }}</label>@endforeach</div></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field name="level" :label="__('ui.career.level')"><x-ui.select name="level"><option value="">—</option>@foreach(config('career.levels') as $l)<option value="{{ $l }}" @selected(old('level', $path->level) === $l)>{{ __('ui.career.level_'.$l) }}</option>@endforeach</x-ui.select></x-ui.field>
                    <x-ui.field name="estimated_hours" :label="__('ui.career.hours_total')"><x-ui.input type="number" min="1" max="2000" name="estimated_hours" :value="old('estimated_hours', $path->estimated_hours)" /></x-ui.field>
                </div>
            </fieldset>
            <div class="flex gap-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button></div>
        </form>
    </x-ui.card>
    <section class="space-y-3">
        <h2 class="text-xl font-bold text-heading">{{ __('ui.paths.courses') }}</h2>
        <ol class="divide-y divide-line overflow-hidden rounded-md border border-line bg-surface">
            @forelse($steps as $n => $step)
                <li class="flex items-center gap-2 px-4 py-2"><span class="w-6 text-muted">{{ $n + 1 }}</span><span class="flex-1">{{ $stepItems->get($step->learning_item_id)?->title }}</span>
                    <form method="POST" action="{{ route('learning.paths.move', [$path->id, $step->id, -1]) }}">@csrf<button class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.up') }}" @disabled($loop->first)><x-ui.icon name="arrow-up" /></button></form>
                    <form method="POST" action="{{ route('learning.paths.move', [$path->id, $step->id, 1]) }}">@csrf<button class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.down') }}" @disabled($loop->last)><x-ui.icon name="arrow-down" /></button></form>
                    <form method="POST" action="{{ route('learning.paths.remove', [$path->id, $step->id]) }}">@csrf @method('DELETE')<button class="cursor-pointer p-1.5 text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form></li>
            @empty
                <li class="px-4 py-3 text-muted">{{ __('ui.paths.no_courses') }}</li>
            @endforelse
        </ol>
        <form method="POST" action="{{ route('learning.paths.add', $path->id) }}" class="flex gap-2">@csrf
            <x-ui.select name="learning_item_id">@foreach($available as $a)<option value="{{ $a->id }}">{{ $a->title }}</option>@endforeach</x-ui.select><x-ui.button type="submit" icon="plus">{{ __('ui.org.add') }}</x-ui.button></form>
    </section>
    <form method="POST" action="{{ route('learning.paths.destroy', $path->id) }}" onsubmit="return confirm('{{ __('ui.outline.confirm_delete') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('ui.common.delete') }}</x-ui.button></form>
</div>
@endsection
