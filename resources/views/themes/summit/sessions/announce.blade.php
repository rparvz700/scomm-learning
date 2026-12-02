@extends('themes.summit.layouts.app')
@section('title', __('ui.ann.announce_title'))
@section('content')
@php
    $a = $announcement;
    $mode = old('audience_mode', $a->audience_mode ?: 'everyone');
    $pick = fn (string $type) => collect(old($type, $chosen->get($type, [])))->map(fn ($v) => (string) $v)->all();
    $peopleText = old('people', $people->pluck('email')->implode("\n"));
    $stamp = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $locked = $a->exists && $a->status === 'open';
@endphp
<div class="container-page max-w-4xl space-y-4 py-6">
    @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'announce'])
    @if(session('info'))<x-ui.alert type="info" dismissible>{{ session('info') }}</x-ui.alert>@endif
    @if($errors->any())<x-ui.alert type="danger">{{ __('ui.sform.err_fix') }}</x-ui.alert>@endif
    @if($a->exists)
        <x-ui.alert :type="$a->status === 'open' ? 'success' : ($a->status === 'cancelled' ? 'danger' : 'info')">
            {{ __('ui.ann.state_'.$a->status) }}@if($a->status === 'open') · {{ $a->isOpen() ? __('ui.ann.closes_at', ['when' => $a->closes_at->translatedFormat('j M Y, H:i')]) : __('ui.ann.closed_at', ['when' => $a->closes_at->translatedFormat('j M Y, H:i')]) }} · <a class="font-bold underline" href="{{ route('sessions.interests', $session->id) }}">{{ __('ui.ann.go_interest') }}</a>@endif
        </x-ui.alert>
    @endif

    <x-ui.card :padding="false">
        <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="bullhorn" /> {{ __('ui.ann.announce_title') }}</div>
        <form method="post" action="{{ route('sessions.announce.save', $session->id) }}" enctype="multipart/form-data" class="space-y-5 p-4 sm:p-5"
              x-data="announceForm({ mode: @js($mode), url: @js(route('sessions.announce.reach')), count: @js($reach) })" x-init="init()">
            @csrf

            {{-- who --}}
            <fieldset class="space-y-3">
                <legend class="text-sm font-bold text-ink">{{ __('ui.ann.audience') }} <span class="text-danger-text" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="audience_mode" value="everyone" x-model="mode" x-on:change="refresh()"> {{ __('ui.ann.everyone') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="audience_mode" value="selected" x-model="mode" x-on:change="refresh()"> {{ __('ui.ann.selected') }}</label>
                </div>
                @error('audience_mode')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
                <div x-show="mode === 'selected'" x-cloak class="grid gap-4 rounded-md border border-line bg-surface-2 p-4 md:grid-cols-3" x-on:change="refresh()">
                    <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.org.company') }}</p>
                        <div class="max-h-44 space-y-1 overflow-auto">@foreach($companies as $c)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="company[]" value="{{ $c->slug }}" @checked(in_array($c->slug, $pick('company'), true))> {{ $c->name }}</label>@endforeach</div></div>
                    <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.org.department') }}</p>
                        <div class="max-h-44 space-y-1 overflow-auto">@foreach($departments as $d)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="department[]" value="{{ $d->id }}" @checked(in_array((string) $d->id, $pick('department'), true))> {{ $d->name }}</label>@endforeach</div></div>
                    <div><p class="mb-1 text-sm font-bold text-ink">{{ __('ui.org.designation') }}</p>
                        <div class="max-h-44 space-y-1 overflow-auto">@foreach($designations as $d)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="designation[]" value="{{ $d->id }}" @checked(in_array((string) $d->id, $pick('designation'), true))> {{ $d->name }}</label>@endforeach</div></div>
                    <x-ui.field name="people" :label="__('ui.ann.people')" :hint="__('ui.ann.people_hint')" class="md:col-span-3"><x-ui.textarea name="people" rows="3" x-on:input.debounce.500ms="refresh()">{{ $peopleText }}</x-ui.textarea></x-ui.field>
                </div>
                <p class="text-sm font-bold text-heading" aria-live="polite"><x-ui.icon name="users" /> <span x-text="countText"></span></p>
            </fieldset>

            {{-- when --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field :label="__('ui.ann.closes')" name="closes_at" required :hint="__('ui.ann.tz_hint')"><x-ui.input type="datetime-local" name="closes_at" :value="old('closes_at', $stamp($a->closes_at))" required /></x-ui.field>
                <x-ui.field :label="__('ui.ann.opens')" name="opens_at" :hint="__('ui.ann.opens_hint')"><x-ui.input type="datetime-local" name="opens_at" :value="old('opens_at', $stamp($a->opens_at))" /></x-ui.field>
                <x-ui.field :label="__('ui.ann.seats')" name="seats" :hint="__('ui.ann.seats_hint')"><x-ui.input type="number" min="1" name="seats" :value="old('seats', $a->seats)" /></x-ui.field>
            </div>

            {{-- the letter: English, with an optional Bangla version of each text --}}
            <fieldset class="space-y-4 rounded-md border border-line p-4" x-data="{ lang: 'en' }">
                <legend class="px-2 text-base font-bold text-heading">{{ __('ui.ann.letter') }}</legend>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-muted">{{ __('ui.ann.letter_hint') }}</p>
                    <div class="flex gap-1 rounded-md border border-line p-1" role="group" aria-label="{{ __('ui.ann.letter') }}">
                        <button type="button" class="cursor-pointer rounded-sm px-3 py-1 text-sm font-bold" :class="lang === 'en' ? 'bg-brand text-on-brand' : 'text-ink hover:bg-surface-2'" x-on:click="lang = 'en'">English</button>
                        <button type="button" class="cursor-pointer rounded-sm px-3 py-1 text-sm font-bold" :class="lang === 'bn' ? 'bg-brand text-on-brand' : 'text-ink hover:bg-surface-2'" x-on:click="lang = 'bn'">বাংলা</button>
                    </div>
                </div>
                @if($earlier->isNotEmpty() && (! $a->exists || $a->status === 'draft'))
                    <label class="flex flex-wrap items-center gap-2 text-sm"><span class="font-bold text-ink">{{ __('ui.ann.copy_from') }}</span>
                        <select class="h-9 rounded-sm border border-line bg-surface px-2 text-sm" onchange="if (this.value) location.href = this.value" aria-label="{{ __('ui.ann.copy_from') }}">
                            <option value="">—</option>
                            @foreach($earlier as $e)<option value="{{ route('sessions.announce', ['id' => $session->id, 'copy' => $e->id]) }}" @selected((int) request('copy') === $e->id)>{{ $e->session?->title }}@if($e->session?->batch_no) ({{ $e->session->batch_no }})@endif</option>@endforeach
                        </select></label>
                @endif

                @php($bn = (array) old('bn', $a->lang_bn ?? []))
                <div x-show="lang === 'en'" class="space-y-4">
                    <x-ui.field :label="__('ui.ann.f_greeting')" name="greeting"><x-ui.input name="greeting" :value="old('greeting', $a->greeting)" :placeholder="__('ui.ann.greeting')" maxlength="120" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.f_intro')" name="intro" :hint="__('ui.ann.format_hint')"><x-ui.textarea name="intro" rows="5">{{ old('intro', $a->intro) }}</x-ui.textarea></x-ui.field>
                    @include('themes.summit.sessions._list-editor', ['name' => 'key_areas', 'label' => __('ui.ann.key_areas'), 'items' => old('key_areas', $a->key_areas ?? [])])
                    @include('themes.summit.sessions._list-editor', ['name' => 'notes', 'label' => __('ui.ann.important_notes'), 'items' => old('notes', $a->notes ?? [])])
                    <x-ui.field :label="__('ui.ann.f_closing')" name="closing" :hint="__('ui.ann.closing_hint')"><x-ui.textarea name="closing" rows="2">{{ old('closing', $a->closing) }}</x-ui.textarea></x-ui.field>
                    <x-ui.field :label="__('ui.ann.f_signature')" name="signature" :hint="__('ui.ann.signature_hint')"><x-ui.input name="signature" :value="old('signature', $a->signature)" :placeholder="__('ui.ann.signature_default')" maxlength="255" /></x-ui.field>
                </div>
                <div x-show="lang === 'bn'" x-cloak class="space-y-4">
                    <p class="text-xs text-muted">{{ __('ui.ann.bn_hint') }}</p>
                    <x-ui.field :label="__('ui.ann.f_greeting')" name="bn.greeting"><x-ui.input name="bn[greeting]" aria-label="{{ __('ui.ann.f_greeting') }}" :value="$bn['greeting'] ?? ''" maxlength="120" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.f_intro')" name="bn.intro"><x-ui.textarea name="bn[intro]" aria-label="{{ __('ui.ann.f_intro') }}" rows="5">{{ $bn['intro'] ?? '' }}</x-ui.textarea></x-ui.field>
                    @include('themes.summit.sessions._list-editor', ['name' => 'bn[key_areas]', 'label' => __('ui.ann.key_areas'), 'items' => $bn['key_areas'] ?? []])
                    @include('themes.summit.sessions._list-editor', ['name' => 'bn[notes]', 'label' => __('ui.ann.important_notes'), 'items' => $bn['notes'] ?? []])
                    <x-ui.field :label="__('ui.ann.f_closing')" name="bn.closing"><x-ui.textarea name="bn[closing]" aria-label="{{ __('ui.ann.f_closing') }}" rows="2">{{ $bn['closing'] ?? '' }}</x-ui.textarea></x-ui.field>
                    <x-ui.field :label="__('ui.ann.f_signature')" name="bn.signature"><x-ui.input name="bn[signature]" aria-label="{{ __('ui.ann.f_signature') }}" :value="$bn['signature'] ?? ''" maxlength="255" /></x-ui.field>
                </div>
            </fieldset>

            {{-- speakers, venue note, nomination link and contact --}}
            <fieldset class="space-y-4 rounded-md border border-line p-4">
                <legend class="px-2 text-base font-bold text-heading">{{ __('ui.ann.details') }}</legend>
                <div x-data="speakerList({ trainers: @js($trainers->map(fn ($t) => ['id' => (string) $t->id, 'label' => collect([$t->name, $t->designation, $t->institute])->filter()->implode(', ')])->values()->all()), selected: @js(old('speakers', $speakerIds)) })" class="space-y-2">
                    <p class="text-sm font-bold text-ink">{{ __('ui.ann.speakers') }}</p>
                    <p class="text-xs text-muted">{{ __('ui.ann.speakers_hint') }}</p>
                    <template x-for="(id, i) in selected" :key="i">
                        <div class="flex flex-wrap items-center gap-2">
                            <select name="speakers[]" x-model="selected[i]" class="h-10 min-w-56 flex-1 rounded-sm border border-line bg-surface px-3 text-sm text-ink" :aria-label="'{{ __('ui.ann.speaker') }} ' + (i + 1)">
                                <option value="">—</option>
                                <template x-for="t in trainers" :key="t.id"><option :value="t.id" x-text="t.label" :selected="t.id === id"></option></template>
                            </select>
                            <button type="button" class="cursor-pointer rounded-sm border border-line px-2 py-1 text-sm hover:bg-surface-2" x-on:click="move(i, -1)" :disabled="i === 0" aria-label="{{ __('ui.ann.move_up') }}">↑</button>
                            <button type="button" class="cursor-pointer rounded-sm border border-line px-2 py-1 text-sm hover:bg-surface-2" x-on:click="move(i, 1)" :disabled="i === selected.length - 1" aria-label="{{ __('ui.ann.move_down') }}">↓</button>
                            <button type="button" class="cursor-pointer rounded-sm px-2 py-1 text-sm text-danger-text hover:bg-danger-bg" x-on:click="selected.splice(i, 1)">{{ __('ui.sessions.remove_day') }}</button>
                        </div>
                    </template>
                    <x-ui.button type="button" variant="outline" size="sm" icon="plus" x-on:click="selected.push('')">{{ __('ui.ann.add_speaker') }}</x-ui.button>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.field :label="__('ui.ann.venue_note')" name="venue_note" :hint="__('ui.ann.venue_note_hint')"><x-ui.input name="venue_note" :value="old('venue_note', $a->venue_note)" maxlength="255" /></x-ui.field>
                    <div></div>
                    <x-ui.field :label="__('ui.ann.nomination_link')" name="nomination_url" :hint="__('ui.ann.nomination_hint')"><x-ui.input type="url" name="nomination_url" :value="old('nomination_url', $a->nomination_url)" placeholder="https://" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.nomination_label')" name="nomination_label"><x-ui.input name="nomination_label" :value="old('nomination_label', $a->nomination_label)" :placeholder="__('ui.ann.nominate')" maxlength="80" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.contact_name')" name="contact_name"><x-ui.input name="contact_name" :value="old('contact_name', $a->contact_name)" maxlength="150" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.contact_phone')" name="contact_phone"><x-ui.input name="contact_phone" :value="old('contact_phone', $a->contact_phone)" maxlength="50" /></x-ui.field>
                    <x-ui.field :label="__('ui.ann.contact_email')" name="contact_email"><x-ui.input type="email" name="contact_email" :value="old('contact_email', $a->contact_email)" maxlength="191" /></x-ui.field>
                </div>
            </fieldset>
            {{-- attachments travel with the e-mail --}}
            <div class="space-y-2">
                <p class="text-sm font-bold text-ink">{{ __('ui.ann.files') }}</p>
                @foreach($a->files as $file)
                    @if(str_starts_with((string) $file->mime, 'image/'))<label class="flex items-center gap-2 text-sm"><input type="radio" name="cover_file_id" value="{{ $file->id }}" @checked((int) old('cover_file_id', $a->cover_file_id) === $file->id)> {{ __('ui.ann.use_cover') }}: {{ $file->name }}</label>@endif
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_files[]" value="{{ $file->id }}"> <x-ui.icon name="paperclip" /> {{ $file->name }} <span class="text-xs text-muted">({{ number_format($file->size / 1024, 0) }} KB) · {{ __('ui.ann.remove_file') }}</span>@unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($file->path)) <x-ui.badge variant="danger">{{ __('ui.ann.file_missing') }}</x-ui.badge>@endunless</label>
                @endforeach
                <input type="file" name="files[]" multiple aria-label="{{ __('ui.ann.files') }}" class="block w-full text-sm text-ink file:me-3 file:cursor-pointer file:rounded-sm file:border file:border-line file:bg-surface-2 file:px-3 file:py-2">
                <p class="text-xs text-muted">{{ __('ui.ann.files_hint') }}</p>
                @error('files')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
                @error('files.*')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="action" value="publish" icon="paper-plane" onclick="return confirm({{ \Illuminate\Support\Js::from(__('ui.ann.publish_confirm')) }})">{{ $locked ? __('ui.ann.publish_again') : __('ui.ann.publish') }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="draft" variant="outline" icon="save">{{ __('ui.ann.save_draft') }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="preview" variant="outline" icon="eye">{{ __('ui.ann.save_preview') }}</x-ui.button>
                <x-ui.button :href="route('sessions.show', $session->id)" variant="ghost">{{ __('ui.common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if($a->exists && $a->status !== 'cancelled')
        <form method="post" action="{{ route('sessions.announce.cancel', $session->id) }}" onsubmit="return confirm(@js(__('ui.ann.cancel_confirm')))">@csrf<x-ui.button type="submit" variant="outline" size="sm" icon="ban">{{ __('ui.ann.cancel') }}</x-ui.button></form>
    @endif
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('speakerList', (cfg) => ({
            trainers: cfg.trainers, selected: (cfg.selected || []).map(String),
            move(i, d) { const j = i + d; if (j < 0 || j >= this.selected.length) return; const a = [...this.selected]; [a[i], a[j]] = [a[j], a[i]]; this.selected = a; },
        }));

        // a list of one-line items (bullets): add, remove, reorder; pasting several lines splits them into rows
        window.Alpine.data('listEditor', (cfg) => ({
            items: (cfg.items && cfg.items.length ? cfg.items : []).map(String),
            move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; const a = [...this.items]; [a[i], a[j]] = [a[j], a[i]]; this.items = a; },
            paste(e, i) {
                const text = (e.clipboardData || window.clipboardData).getData('text');
                const lines = text.split(/\r?\n/).map((l) => l.replace(/^[\s•·\-–*]+/, '').trim()).filter(Boolean);
                if (lines.length < 2) return;
                e.preventDefault();
                this.items.splice(i, 1, ...lines);
            },
        }));

        window.Alpine.data('announceForm', (cfg) => ({
            mode: cfg.mode, count: cfg.count, timer: null,
            get countText() { return @js(__('ui.ann.reach')).replace(':count', Number(this.count).toLocaleString()); },
            init() { this.refresh(); },
            refresh() {
                clearTimeout(this.timer);
                this.timer = setTimeout(async () => {
                    const params = new URLSearchParams(new FormData(this.$el));
                    params.delete('_token'); params.delete('message'); params.delete('closes_at'); params.delete('opens_at'); params.delete('seats'); params.delete('files[]');
                                        try {
                        const res = await fetch(cfg.url + '?' + params.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                        if (res.ok) this.count = (await res.json()).count;
                    } catch (e) { /* keep the last number */ }
                }, 250);
            },
        }));
    });
</script>
@endonce
@endsection
