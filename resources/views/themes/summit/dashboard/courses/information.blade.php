@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.tab_info'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6" x-data="{ ...topics('{{ $course->second_category_id }}'), thumb: {{ (int) $course->thumbnail_id }}, thumbUrl: @js($course->thumbnail_id ? media_image_uri($course->media)->image_sm : null), busy: false, error: null,
    async pick(e) { const f = e.target.files[0]; if (!f) return; this.busy = true; this.error = null; const body = new FormData(); body.append('file', f);
        const r = await fetch('{{ route('studio.image') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body, credentials: 'same-origin' });
        const j = await r.json(); if (r.ok) { this.thumb = j.id; this.thumbUrl = j.url; } else { this.error = j.message || @js(__('ui.inst.upload_failed')); } this.busy = false; } }">
    @include('themes.summit.dashboard.courses._nav')
    <x-ui.card><form method="POST" action="" class="space-y-4">@csrf
        <x-ui.field name="title" :label="__('ui.inst.course_title')" required><x-ui.input name="title" :value="old('title', $course->title)" maxlength="120" required /></x-ui.field>
        <x-ui.field name="short_description" :label="__('ui.inst.subtitle')"><x-ui.input name="short_description" :value="old('short_description', $course->short_description)" maxlength="220" /></x-ui.field>
        <x-ui.field name="description" :label="__('ui.course.description')"><x-ui.textarea name="description" rows="8">{{ old('description', $course->description) }}</x-ui.textarea></x-ui.field>
        <x-ui.field name="benefits" :label="__('ui.course.objectives')" :hint="__('ui.inst.one_per_line')"><x-ui.textarea name="benefits" rows="4">{{ old('benefits', $course->benefits) }}</x-ui.textarea></x-ui.field>
        <x-ui.field name="requirements" :label="__('ui.course.requirements')" :hint="__('ui.inst.one_per_line')"><x-ui.textarea name="requirements" rows="3">{{ old('requirements', $course->requirements) }}</x-ui.textarea></x-ui.field>
        @include('themes.summit.dashboard.courses._category')
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.field name="level" :label="__('ui.catalogue.level')"><x-ui.select name="level">@foreach([0, 1, 2, 3, 4] as $l)<option value="{{ $l }}" @selected((int) old('level', $course->level) === $l)>{{ __('ui.levels.'.$l) }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="company" :label="__('ui.org.company')"><x-ui.select name="company"><option value="all">—</option>@foreach(config('lms.companies') as $slug => $c)<option value="{{ $slug }}" @selected(old('company', $course->company) === $slug)>{{ $c['label'] }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="est_completion_date" :label="__('ui.inst.complete_by')"><x-ui.input name="est_completion_date" type="date" :value="old('est_completion_date', $course->est_completion_date?->format('Y-m-d'))" /></x-ui.field>
        </div>
        <div class="space-y-2"><label for="thumb" class="block text-sm font-bold">{{ __('ui.inst.thumbnail') }}</label>
            <img x-show="thumbUrl" :src="thumbUrl" alt="" class="aspect-video w-60 rounded-md object-cover">
            <input id="thumb" type="file" accept="image/*" x-on:change="pick" x-bind:disabled="busy" class="block text-sm"><input type="hidden" name="thumbnail_id" :value="thumb">
            <p x-show="error" x-cloak class="text-sm font-bold text-danger-text" role="alert" x-text="error"></p></div>
        <div class="flex gap-2"><x-ui.button type="submit" name="save" value="save">{{ __('ui.common.save') }}</x-ui.button><x-ui.button type="submit" name="save" value="save_next" variant="outline">{{ __('ui.inst.save_next') }}</x-ui.button></div>
    </form></x-ui.card>
</div>
@include('themes.summit.dashboard.courses._topics_js')
@endsection
