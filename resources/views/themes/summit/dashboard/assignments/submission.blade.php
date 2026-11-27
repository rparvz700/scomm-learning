@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.submission'))
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.inst.submissions') => route('assignment_submissions', $submission->assignment_id), $submission->student?->name => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ $submission->student?->name }}</h1>
    @if($submission->text_submission)<x-ui.card><h2 class="mb-2 font-bold text-heading">{{ __('ui.inst.your_answer') }}</h2><div class="prose-lite text-sm">{!! clean_html($submission->text_submission) !!}</div></x-ui.card>@endif
    @foreach($submission->attachments as $att)@if($att->media)<a class="block text-sm text-link hover:underline" href="{{ route('attachment_download', $att->hash_id) }}"><x-ui.icon name="paperclip" /> {{ $att->media->name ?: $att->media->slug_ext }} <span class="text-muted">({{ $att->media->readable_size }})</span></a>@endif @endforeach
    <x-ui.card class="space-y-3">
        <h2 class="text-lg font-bold text-heading">{{ __('ui.inst.evaluate') }}</h2>
        <form method="POST" action="" class="space-y-3">@csrf
            <x-ui.field name="give_numbers" :label="__('ui.inst.give_numbers').' / '.$submission->assignment->option('total_number')" required><x-ui.input name="give_numbers" :value="old('give_numbers', $submission->earned_numbers)" required /></x-ui.field>
            <x-ui.field name="evaluation_notes" :label="__('ui.inst.evaluation_notes')"><x-ui.textarea name="evaluation_notes" rows="4">{{ old('evaluation_notes', strip_tags((string) $submission->instructors_note)) }}</x-ui.textarea></x-ui.field>
            <x-ui.button type="submit">{{ __('ui.inst.evaluate') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
