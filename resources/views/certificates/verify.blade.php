@extends('themes.summit.layouts.guest')
@section('title', __('ui.certificate.verify_title'))
@section('content')
<x-ui.card class="p-6 sm:p-8">
    <h1 class="mb-4 text-2xl font-bold text-heading">{{ __('ui.certificate.verify_title') }}</h1>
    @if(! $certificate)
        <x-ui.alert type="danger">{{ __('ui.certificate.not_found') }}</x-ui.alert>
    @else
        @if($certificate->isValid())
            <x-ui.alert type="success" class="mb-4"><strong>{{ __('ui.certificate.valid') }}</strong></x-ui.alert>
        @else
            <x-ui.alert type="warning" class="mb-4"><strong>{{ __('ui.certificate.revoked') }}</strong></x-ui.alert>
        @endif
        <dl class="space-y-3 text-sm">
            <div><dt class="text-muted">{{ __('ui.certificate.awarded_to') }}</dt><dd class="text-lg font-bold text-heading">{{ $certificate->holder_name }}</dd></div>
            <div><dt class="text-muted">{{ __('ui.certificate.for') }}</dt><dd class="font-bold">{{ $certificate->title }}</dd></div>
            <div><dt class="text-muted">{{ __('ui.certificate.issued') }}</dt><dd>{{ $certificate->issued_at->translatedFormat('j F Y') }}</dd></div>
            <div><dt class="text-muted">{{ __('ui.certificate.code') }}</dt><dd class="font-mono">{{ $certificate->code }}</dd></div>
        </dl>
        <p class="mt-6 text-xs text-muted">{{ __('ui.certificate.by') }}</p>
    @endif
</x-ui.card>
@endsection
