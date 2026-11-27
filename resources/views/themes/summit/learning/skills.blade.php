@extends('themes.summit.layouts.app')
@section('title', __('ui.career.skills_title'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.manage.group_lnd') => route('manage', 'lnd'), __('ui.career.skills_title') => null]" />
    <div><h1 class="text-3xl font-bold text-heading">{{ __('ui.career.skills_title') }}</h1><p class="mt-1 text-sm text-muted">{{ __('ui.career.skills_intro') }}</p></div>

    <div class="flex flex-wrap items-center gap-3"><x-ui.button :href="route('learning.skills.courses')" variant="outline" icon="book">{{ __('ui.career.course_tags') }}</x-ui.button><span class="text-sm text-muted">{{ __('ui.career.course_tags_hint') }}</span></div>
    <x-ui.card>
        <form method="post" action="{{ route('learning.skills.store') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">@csrf
            <x-ui.field name="name_en" :label="__('ui.career.name_en')" required><x-ui.input name="name_en" required maxlength="120" /></x-ui.field>
            <x-ui.field name="name_bn" :label="__('ui.career.name_bn')"><x-ui.input name="name_bn" maxlength="120" /></x-ui.field>
            <x-ui.button type="submit" icon="plus">{{ __('ui.org.add') }}</x-ui.button>
        </form>
    </x-ui.card>

    <ul class="divide-y divide-line overflow-hidden rounded-md border border-line bg-surface">
        @foreach($areas as $a)
            <li @class(['flex flex-wrap items-center gap-2 px-4 py-3', 'opacity-60' => ! $a->active])>
                <form method="post" action="{{ route('learning.skills.update', $a->id) }}" class="flex min-w-72 flex-1 flex-wrap items-center gap-2">@csrf
                    <input name="name_en" value="{{ $a->name_en }}" required maxlength="120" aria-label="{{ __('ui.career.name_en') }}" class="h-9 min-w-40 flex-1 rounded-sm border border-line bg-surface px-2 text-sm text-ink">
                    <input name="name_bn" value="{{ $a->name_bn }}" maxlength="120" aria-label="{{ __('ui.career.name_bn') }}" class="h-9 min-w-40 flex-1 rounded-sm border border-line bg-surface px-2 text-sm text-ink">
                    <button class="cursor-pointer text-sm font-bold text-link hover:underline">{{ __('ui.common.save') }}</button>
                </form>
                <span class="text-xs text-muted">{{ trans_choice('ui.career.paths_n', (int) ($usage[$a->id] ?? 0), ['count' => (int) ($usage[$a->id] ?? 0)]) }}</span>
                <form method="post" action="{{ route('learning.skills.move', [$a->id, -1]) }}">@csrf<button class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.up') }}" @disabled($loop->first)><x-ui.icon name="arrow-up" /></button></form>
                <form method="post" action="{{ route('learning.skills.move', [$a->id, 1]) }}">@csrf<button class="cursor-pointer p-1.5" aria-label="{{ __('ui.outline.down') }}" @disabled($loop->last)><x-ui.icon name="arrow-down" /></button></form>
                <form method="post" action="{{ route('learning.skills.toggle', $a->id) }}">@csrf<button class="cursor-pointer text-sm text-link hover:underline">{{ $a->active ? __('ui.career.switch_off') : __('ui.career.switch_on') }}</button></form>
            </li>
        @endforeach
    </ul>

    <section class="space-y-2">
        <h2 class="text-xl font-bold text-heading">{{ __('ui.career.tag_overview') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.career.tag_overview_hint') }}</p>
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col">{{ __('ui.paths.name') }}</th><th scope="col">{{ __('ui.career.areas') }}</th><th scope="col">{{ __('ui.career.level') }}</th><th scope="col">{{ __('ui.career.prepares') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($paths as $p)
                @php($missing = $p->skillAreas->isEmpty() || ! $p->level || ! $p->prepares_for)
                <tr><td class="font-bold">{{ $p->title }}</td>
                    <td>@forelse($p->skillAreas as $a)<x-ui.badge>{{ $a->name() }}</x-ui.badge> @empty<x-ui.badge variant="warning">{{ __('ui.career.not_tagged') }}</x-ui.badge>@endforelse</td>
                    <td>{{ $p->level ? __('ui.career.level_'.$p->level) : '—' }}</td>
                    <td>{{ $p->prepares_for ? collect($p->prepares_for)->map(fn ($d) => __('ui.career.dir_'.$d))->implode(', ') : '—' }}</td>
                    <td class="text-end"><x-ui.button :href="route('learning.paths.edit', $p->id)" size="sm" :variant="$missing ? 'primary' : 'outline'">{{ __('ui.career.tag_it') }}</x-ui.button></td></tr>
            @empty
                <tr><td colspan="5" class="text-muted">{{ __('ui.paths.none') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
@endsection
