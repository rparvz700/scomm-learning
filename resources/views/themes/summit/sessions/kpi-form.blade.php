@extends('themes.summit.layouts.app')
@php($editing = $kpi->exists)
@section('title', $editing ? __('ui.qbank.edit_kpi') : __('ui.qbank.create_kpi'))
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.qbank.kpis_title') => route('sessions.kpis'), ($editing ? __('ui.common.edit') : __('ui.qbank.create')) => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $editing ? __('ui.qbank.edit_kpi') : __('ui.qbank.create_kpi') }}</h1>
    <x-ui.card :padding="false">
        <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="{{ $editing ? 'edit' : 'plus-circle' }}" /> {{ __('ui.qbank.kpi_info') }}</div>
        <form method="post" action="{{ $editing ? route('sessions.kpis.update', $kpi->id) : route('sessions.kpis.store') }}" class="space-y-4 p-4">
            @csrf @if($editing) @method('PUT') @endif
            <x-ui.field name="name" :label="__('ui.qbank.col_name')" required><x-ui.input name="name" :value="old('name', $kpi->name)" required maxlength="255" /></x-ui.field>
            <x-ui.field name="description" :label="__('ui.qbank.col_description')"><x-ui.textarea name="description" rows="3" maxlength="1000">{{ old('description', $kpi->description) }}</x-ui.textarea></x-ui.field>
            <x-ui.field name="weight" :label="__('ui.qbank.weight_pct')" required><x-ui.input type="number" step="0.01" min="0" max="100" name="weight" :value="old('weight', $kpi->weight)" required /></x-ui.field>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" icon="save">{{ $editing ? __('ui.qbank.update_kpi') : __('ui.qbank.create_kpi') }}</x-ui.button>
                <x-ui.button :href="route('sessions.kpis')" variant="outline" icon="times">{{ __('ui.common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
