@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.media'))
@section('content')
<div class="container-page space-y-4 py-6" x-data="{ busy: false, error: null, edit: null,
    async upload(e) { this.busy = true; this.error = null; const body = new FormData(); [...e.target.files].forEach(f => body.append('files[]', f));
        const r = await fetch('{{ route('post_media_upload') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body, credentials: 'same-origin' });
        const j = await r.json().catch(() => ({})); if (r.ok && j.success) location.reload(); else { this.error = j.msg || j.message || @js(__('ui.inst.upload_failed')); this.busy = false; } },
    async save() { const body = new URLSearchParams({ media_id: this.edit.id, title: this.edit.title || '', alt_text: this.edit.alt || '' });
        const r = await fetch('{{ route('media_update') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body, credentials: 'same-origin' }); if (r.ok) location.reload(); },
    async remove(id) { if (!confirm(@js(__('ui.outline.confirm_delete')))) return; const body = new URLSearchParams({ media_ids: id });
        const r = await fetch('{{ route('delete_media') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' }, body, credentials: 'same-origin' }); if (r.ok) location.reload(); } }">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.manage.group_lnd') }}</h1>
    @include('themes.summit.admin._nav', ['navGroup' => 'lnd'])
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex items-end gap-2"><x-ui.field name="q" :label="__('ui.search.label')"><x-ui.input type="search" name="q" :value="request('q')" /></x-ui.field><x-ui.button type="submit" size="sm">{{ __('ui.catalogue.apply') }}</x-ui.button></form>
        <div><label for="up" class="mb-1 block text-sm font-bold">{{ __('ui.admin.upload') }}</label><input id="up" type="file" multiple x-on:change="upload" x-bind:disabled="busy" class="text-sm"></div>
    </div>
    <p x-show="error" x-cloak class="text-sm font-bold text-danger-text" role="alert" x-text="error"></p>

    @if($medias->isEmpty())<x-ui.card><x-ui.empty-state icon="images" :title="__('ui.my.empty')" /></x-ui.card>@else
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach($medias as $media)
            @php($isImage = str_starts_with((string) $media->mime_type, 'image'))
            <li class="overflow-hidden rounded-md border border-line bg-surface">
                <div class="flex aspect-video items-center justify-center bg-surface-2">@if($isImage)<img src="{{ media_image_uri($media)->image_sm }}" alt="{{ $media->alt_text }}" loading="lazy" class="size-full object-cover">@else<x-ui.icon name="file" class="text-4xl text-muted" />@endif</div>
                <div class="space-y-1 p-2 text-xs"><p class="truncate font-bold" title="{{ $media->name }}">{{ $media->title ?: $media->name }}</p><p class="text-muted">{{ $media->readable_size ?? $media->file_size }} · {{ $media->mime_type }}</p>
                    <div class="flex gap-1"><x-ui.button type="button" size="sm" variant="ghost" x-on:click="edit = { id: {{ $media->id }}, title: {{ \Illuminate\Support\Js::from((string) $media->title) }}, alt: {{ \Illuminate\Support\Js::from((string) $media->alt_text) }} }">{{ __('ui.common.edit') }}</x-ui.button><x-ui.button type="button" size="sm" variant="ghost" class="!text-danger-text" x-on:click="remove({{ $media->id }})">{{ __('ui.common.delete') }}</x-ui.button></div></div>
            </li>
        @endforeach
    </ul>
    {{ $medias->links() }}@endif

    <div x-show="edit" x-cloak class="dialog-backdrop fixed inset-0 z-50 flex items-center justify-center p-4" x-on:keydown.escape.window="edit = null" role="dialog" aria-modal="true" aria-labelledby="media-edit">
        <x-ui.card class="dialog-panel w-full max-w-md space-y-3"><h2 id="media-edit" class="text-lg font-bold text-heading">{{ __('ui.common.edit') }}</h2>
            <template x-if="edit"><div class="space-y-3"><x-ui.field :label="__('ui.admin.title')"><x-ui.input x-model="edit.title" maxlength="191" /></x-ui.field><x-ui.field :label="__('ui.admin.alt_text')"><x-ui.input x-model="edit.alt" maxlength="191" /></x-ui.field></div></template>
            <div class="flex gap-2"><x-ui.button type="button" size="sm" x-on:click="save">{{ __('ui.common.save') }}</x-ui.button><x-ui.button type="button" size="sm" variant="ghost" x-on:click="edit = null">{{ __('ui.common.cancel') }}</x-ui.button></div></x-ui.card>
    </div>
</div>
@endsection
