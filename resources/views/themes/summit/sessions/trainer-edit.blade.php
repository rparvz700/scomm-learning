@extends('themes.summit.layouts.app')
@section('title', __('ui.sform.tr_edit'))
@section('content')
<div class="container-page max-w-2xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.sessions.trainers') => route('sessions.trainers'), $trainer->name => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.sform.tr_edit') }}</h1>
    <x-ui.card>
        <form method="post" action="{{ route('sessions.trainers.update', $trainer->id) }}" class="space-y-4">@csrf
            <x-ui.field :label="__('ui.sessions.tr_name')" name="name" required><x-ui.input name="name" :value="old('name', $trainer->name)" required /></x-ui.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field :label="__('ui.sform.tr_designation')" name="designation"><x-ui.input name="designation" :value="old('designation', $trainer->designation)" /></x-ui.field>
                <x-ui.field :label="__('ui.sessions.tr_institute')" name="institute"><x-ui.input name="institute" :value="old('institute', $trainer->institute)" /></x-ui.field>
            </div>
            <x-ui.field :label="__('ui.sessions.tr_email')" name="email"><x-ui.input type="email" name="email" :value="old('email', $trainer->email)" /></x-ui.field>
            <x-ui.field :label="__('ui.sform.tr_bio')" name="bio" :hint="__('ui.sform.tr_bio_hint')"><x-ui.textarea name="bio" rows="3" maxlength="1000">{{ old('bio', $trainer->bio) }}</x-ui.textarea></x-ui.field>
            <div class="flex flex-wrap gap-2"><x-ui.button type="submit" icon="save">{{ __('ui.common.save') }}</x-ui.button><x-ui.button :href="route('sessions.trainers')" variant="outline" icon="times">{{ __('ui.common.cancel') }}</x-ui.button></div>
        </form>
    </x-ui.card>
</div>
@endsection
