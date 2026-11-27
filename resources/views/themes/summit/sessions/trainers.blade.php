@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.trainers'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.sessions.trainers') => null]" />
    <div><h1 class="text-2xl font-bold text-heading">{{ __('ui.sessions.trainers') }}</h1><p class="text-sm text-muted">{{ __('ui.sessions.trainers_intro') }}</p></div>

    <x-ui.card>
        <form method="post" action="{{ route('sessions.trainers.store') }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <x-ui.field :label="__('ui.sessions.tr_name')" name="name" required><x-ui.input name="name" :value="old('name')" required /></x-ui.field>
            <x-ui.field :label="__('ui.sessions.tr_email')" name="email"><x-ui.input type="email" name="email" :value="old('email')" /></x-ui.field>
            <x-ui.field :label="__('ui.sessions.tr_institute')" name="institute"><x-ui.input name="institute" :value="old('institute')" /></x-ui.field>
            <x-ui.field :label="__('ui.sform.tr_designation')" name="designation"><x-ui.input name="designation" :value="old('designation')" /></x-ui.field>
            <x-ui.field :label="__('ui.sessions.tr_type')" name="type">
                <select name="type" id="type" class="block h-10 w-full rounded-sm border border-line bg-surface px-3 text-sm text-ink"><option value="internal">{{ __('ui.sessions.type_internal') }}</option><option value="external">{{ __('ui.sessions.type_external') }}</option></select>
            </x-ui.field>
            <div class="sm:col-span-2"><x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.sessions.tr_add') }}</x-ui.button></div>
        </form>
    </x-ui.card>

    <div data-live-table class="space-y-4">
    <x-ui.table-search :total="$trainers->total()" />
    <x-ui.card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-line text-xs uppercase text-muted"><th class="py-2 pe-3">{{ __('ui.sessions.tr_name') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.tr_type') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.tr_institute') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.tr_linked') }}</th><th></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach($trainers as $t)
                        <tr @class(['opacity-60' => ! $t->active])>
                            <td class="py-2 pe-3 text-ink">{{ $t->name }}@if($t->designation)<span class="block text-xs text-muted">{{ $t->designation }}</span>@endif<span class="block text-xs text-muted">{{ $t->email }}</span></td>
                            <td class="py-2 pe-3">{{ __('ui.sessions.type_'.$t->type) }}</td><td class="py-2 pe-3 text-muted">{{ $t->institute }}</td>
                            <td class="py-2 pe-3">{{ $t->user_id ? '✓' : '—' }}</td>
                            <td class="py-2 text-end whitespace-nowrap"><a href="{{ route('sessions.trainers.edit', $t->id) }}" class="me-3 text-sm font-bold text-link hover:underline">{{ __('ui.common.edit') }}</a><form method="post" class="inline" action="{{ route('sessions.trainers.toggle', $t->id) }}">@csrf<button class="cursor-pointer text-sm text-link hover:underline">{{ $t->active ? __('ui.sessions.tr_active') : __('ui.sessions.tr_inactive') }} · {{ __('ui.sessions.tr_toggle') }}</button></form></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    {{ $trainers->links() }}
    </div>
</div>
@endsection
