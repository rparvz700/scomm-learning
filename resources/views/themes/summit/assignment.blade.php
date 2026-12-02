@extends('themes.summit.layouts.app')
@section('title', $title)
@php
    $sub = $has_submission;
    $total = (float) $assignment->option('total_number');
    $pass = (float) $assignment->option('pass_number');
@endphp
@section('content')
<div class="container-page max-w-3xl space-y-6 py-6">
    <nav class="text-sm"><a href="{{ route('course', $course->slug) }}" class="text-link"><x-ui.icon name="angle-left" class="rtl:rotate-180" /> {{ $course->title }}</a></nav>
    <h1 class="text-3xl font-bold text-heading">{{ $title }}</h1>

    @if(! $isEnrolled)
        <x-ui.alert type="info">{{ __('ui.course.locked') }} <a class="font-bold underline" href="{{ route('course', $course->slug) }}">{{ __('ui.course.enroll') }}</a></x-ui.alert>
    @else
        <x-ui.card class="space-y-2 text-sm">
            <p><x-ui.icon name="star" /> {{ __('ui.inst.total_number') }}: <strong>{{ $total }}</strong> · {{ __('ui.inst.pass_number') }}: <strong>{{ $pass }}</strong></p>
            @if($assignment->text)<div class="prose-lite">{!! clean_html($assignment->text) !!}</div>@endif
            @foreach($assignment->attachments as $att)<a class="block text-link hover:underline" href="{{ route('attachment_download', $att->hash_id) }}"><x-ui.icon name="download" /> {{ $att->media?->title ?: $att->media?->name }}</a>@endforeach
        </x-ui.card>

        @if(! $sub)
            <form method="POST" action="">@csrf<x-ui.button type="submit" icon="play">{{ __('ui.inst.start_assignment') }}</x-ui.button></form>
        @elseif($sub->status === 'submitting')
            <x-ui.card>
                <form method="POST" action="" class="space-y-4" x-data="{ files: [], busy: false, error: null,
                    async upload(e) { this.busy = true; this.error = null; const body = new FormData(); [...e.target.files].forEach(f => body.append('files[]', f));
                        const r = await fetch('{{ route('assignment_upload', [$course->slug, $assignment->id]) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body, credentials: 'same-origin' });
                        const j = await r.json(); if (r.ok) this.files.push(...j.files); else this.error = j.message || @js(__('ui.inst.upload_failed')); this.busy = false; e.target.value = ''; } }">@csrf
                    <x-ui.field name="assignment_text" :label="__('ui.inst.your_answer')"><x-ui.textarea name="assignment_text" rows="8">{{ old('assignment_text') }}</x-ui.textarea></x-ui.field>
                    @if($errors->any())<x-ui.alert type="danger">{{ $errors->first() }}</x-ui.alert>@endif
                    <div class="space-y-2"><label for="files" class="block text-sm font-bold">{{ __('ui.inst.attach_files') }}</label>
                        @if((int) $assignment->option('upload_attachment_limit') > 0 || (int) $assignment->option('upload_attachment_size_limit') > 0)<p class="text-xs text-muted">{{ __('ui.inst.attach_hint', ['files' => (int) $assignment->option('upload_attachment_limit') ?: 10, 'mb' => (int) $assignment->option('upload_attachment_size_limit') ?: 10]) }}</p>@endif
                        <input id="files" type="file" multiple x-on:change="upload" class="block w-full text-sm" x-bind:disabled="busy">
                        <p x-show="error" x-cloak class="text-sm font-bold text-danger-text" role="alert" x-text="error"></p>
                        <ul class="text-sm"><template x-for="f in files" :key="f.id"><li><x-ui.icon name="paperclip" /> <span x-text="f.name"></span><input type="hidden" name="assignment_attachments[]" :value="f.id"></li></template></ul></div>
                    <x-ui.button type="submit">{{ __('ui.inst.submit_assignment') }}</x-ui.button>
                </form>
            </x-ui.card>
        @else
            <x-ui.alert type="success">{{ __('ui.inst.submitted') }}</x-ui.alert>
            @if($sub->is_evaluated)
                @php($ok = (float) $sub->earned_numbers >= $pass)
                <x-ui.card class="space-y-2"><h2 class="text-lg font-bold text-heading">{{ __('ui.inst.result') }}</h2>
                    <p>{{ __('ui.inst.you_got', ['n' => $sub->earned_numbers, 'total' => $total]) }} <x-ui.badge :variant="$ok ? 'success' : 'warning'">{{ $ok ? __('ui.quiz.passed') : __('ui.quiz.failed') }}</x-ui.badge></p>
                    @if($sub->instructors_note)<div class="prose-lite text-sm">{!! clean_html($sub->instructors_note) !!}</div>@endif</x-ui.card>
            @else
                <x-ui.alert type="info">{{ __('ui.inst.waiting_review') }}</x-ui.alert>
            @endif
            @if($sub->text_submission)<x-ui.card><h2 class="mb-2 font-bold text-heading">{{ __('ui.inst.your_answer') }}</h2><div class="prose-lite text-sm">{!! clean_html($sub->text_submission) !!}</div></x-ui.card>@endif
            @foreach($sub->attachments as $att)@if($att->media)<a class="block text-sm text-link hover:underline" href="{{ route('attachment_download', $att->hash_id) }}"><x-ui.icon name="paperclip" /> {{ $att->media->name ?: $att->media->slug_ext }}</a>@endif @endforeach
        @endif
    @endif
</div>
@endsection
