@extends('themes.summit.layouts.app')
@section('title', __('ui.studio.new_course'))
@section('content')
<div class="container-page max-w-2xl space-y-6 py-6" x-data="topics()">
    <x-ui.breadcrumb :items="[__('ui.studio.title') => route('studio.index'), __('ui.studio.new_course') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.studio.new_course') }}</h1>
    <x-ui.card><form method="POST" action="{{ route('create_course') }}" class="space-y-4">@csrf
        <x-ui.field name="title" :label="__('ui.inst.course_title')" required><x-ui.input name="title" :value="old('title')" maxlength="120" required /></x-ui.field>
        <x-ui.field name="short_description" :label="__('ui.inst.subtitle')"><x-ui.input name="short_description" :value="old('short_description')" maxlength="220" /></x-ui.field>
        @include('themes.summit.dashboard.courses._category', ['course' => null])
        <x-ui.field name="level" :label="__('ui.catalogue.level')"><x-ui.select name="level">@foreach([0, 1, 2, 3, 4] as $l)<option value="{{ $l }}" @selected((string) old('level', 0) === (string) $l)>{{ __('ui.levels.'.$l) }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.button type="submit">{{ __('ui.inst.create_continue') }}</x-ui.button>
    </form></x-ui.card>
</div>
@include('themes.summit.dashboard.courses._topics_js')
@endsection
