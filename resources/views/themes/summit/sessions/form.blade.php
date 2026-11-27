@extends('themes.summit.layouts.app')
@section('title', $session->exists ? __('ui.sform.edit_title') : __('ui.sessions.create'))
@push('head')<link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">@endpush
@push('scripts')<script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>@endpush
@section('content')
@php
    $editing = $session->exists;
    $field = fn ($name, $default = null) => old($name, $session->{$name} instanceof \Carbon\CarbonInterface ? $session->{$name}->format('Y-m-d') : ($session->{$name} ?? $default));
    // the days: what was submitted (when the form came back with errors), else the saved days
    $savedDays = old('days') !== null
        ? collect(old('days'))->map(fn ($d) => ['date' => $d['date'] ?? '', 'starts_at' => $d['starts_at'] ?? '', 'ends_at' => $d['ends_at'] ?? ''])->values()->all()
        : $days->map(fn ($d) => ['date' => $d->date->toDateString(), 'starts_at' => $d->starts_at ? substr($d->starts_at, 0, 5) : '', 'ends_at' => $d->ends_at ? substr($d->ends_at, 0, 5) : ''])->values()->all();
    $trainerRows = $trainers->map(fn ($t) => ['id' => (string) $t->id, 'label' => $t->name.($t->institute ? ' - '.$t->institute : '')])->values()->all();
    $categories = array_values(array_unique(array_filter(array_merge($focuses, [$field('focus')]))));
@endphp
<div class="container-page max-w-5xl space-y-4 py-6">
    @if($editing)
        @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'details'])
    @else
        <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.sessions.create') => null]" />
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.sessions.create') }}</h1>
    @endif

    @if(! empty($clashes))
        <x-ui.alert type="warning"><strong>{{ __('ui.sessions.clash_intro') }}</strong><ul class="mt-1 list-disc ps-5">@foreach($clashes as $line)<li>{{ $line }}</li>@endforeach</ul></x-ui.alert>
    @endif
    @if($errors->any())
        <x-ui.alert type="danger">{{ __('ui.sform.err_fix') }}</x-ui.alert>
    @endif

    <x-ui.card :padding="false">
        <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-3 font-bold text-ink"><x-ui.icon name="{{ $editing ? 'edit' : 'plus-circle' }}" /> {{ $editing ? __('ui.sform.info_edit') : __('ui.sform.info') }}</div>
        <form method="post" action="{{ $editing ? route('sessions.update', $session->id) : route('sessions.store') }}" class="space-y-5 p-4 sm:p-5"
              x-data="sessionForm({ days: @js($savedDays), locale: @js(app()->getLocale()), start: '11:00', end: '17:00' })">
            @csrf
            @if($editing) @method('PUT') @endif

            {{-- name and batch --}}
            <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
                <x-ui.field :label="__('ui.sessions.f_title')" name="title" required>
                    <x-ui.input name="title" :value="$field('title')" list="existing-titles" autocomplete="off" required />
                    <datalist id="existing-titles">@foreach($titles as $name)<option value="{{ $name }}">@endforeach</datalist>
                </x-ui.field>
                <x-ui.field :label="__('ui.sessions.f_batch')" name="batch_no" required><x-ui.input name="batch_no" :value="$field('batch_no')" required /></x-ui.field>
            </div>

            {{-- category and mode --}}
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.field :label="__('ui.sform.f_category')" name="focus" required>
                    <x-ui.select name="focus" required>
                        <option value="">{{ __('ui.sform.select_category') }}</option>
                        @foreach($categories as $c)<option value="{{ $c }}" @selected($field('focus') === $c)>{{ $c }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field :label="__('ui.sessions.f_mode')" name="mode" required>
                    <x-ui.select name="mode" required>
                        <option value="">{{ __('ui.sform.select_mode') }}</option>
                        @foreach(['online', 'offline', 'hybrid'] as $m)<option value="{{ $m }}" @selected($field('mode') === $m)>{{ __('ui.sessions.mode_'.$m) }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
            </div>

            {{-- survey windows: trainees, then supervisors --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach(['survey_start' => 'f_survey_trainee_start', 'survey_expiry' => 'f_survey_trainee_expiry', 'manager_survey_start' => 'f_survey_sup_start', 'manager_survey_expiry' => 'f_survey_sup_expiry'] as $name => $label)
                    <x-ui.field :label="__('ui.sform.'.$label)" :name="$name" required><x-ui.input type="date" :name="$name" :value="$field($name)" required /></x-ui.field>
                @endforeach
            </div>

            {{-- date range and the daily schedule it generates --}}
            <div class="space-y-3 rounded-md border border-line bg-surface-2 p-4">
                <x-ui.field :label="__('ui.sform.date_range')" name="date_range" required :hint="$editing ? __('ui.sform.date_range_hint_edit') : __('ui.sform.date_range_hint')">
                    <x-ui.input id="training_date_range" name="date_range" x-ref="range" :placeholder="__('ui.sform.date_range_placeholder')" autocomplete="off" required />
                </x-ui.field>
                <div>
                    <p class="mb-2 text-sm font-bold text-ink">{{ __('ui.sform.daily_schedule') }} <span class="text-danger-text" aria-hidden="true">*</span></p>
                    <div x-show="days.length" class="mb-2 grid grid-cols-[1fr_7rem_7rem_2.5rem] gap-2 text-xs font-bold uppercase text-muted sm:grid-cols-[2fr_1fr_1fr_3rem]"><span>{{ __('ui.sessions.day_date') }}</span><span>{{ __('ui.sessions.day_from') }}</span><span>{{ __('ui.sessions.day_to') }}</span><span class="text-center">{{ __('ui.sform.day_action') }}</span></div>
                    <p x-show="!days.length" class="text-sm italic text-muted" x-text="empty"></p>
                    <div class="space-y-2">
                        <template x-for="(day, i) in days" :key="day.date + i">
                            <div class="grid grid-cols-[1fr_7rem_7rem_2.5rem] items-center gap-2 sm:grid-cols-[2fr_1fr_1fr_3rem]">
                                <div class="flex">
                                    <span class="grid w-16 shrink-0 place-items-center rounded-s-sm border border-e-0 border-line bg-surface-2 text-sm font-bold text-ink" x-text="weekday(day.date)"></span>
                                    <input type="date" readonly :name="`days[${i}][date]`" aria-label="{{ __('ui.sessions.day_date') }}" x-model="day.date" class="block h-10 w-full rounded-e-sm border border-line bg-surface px-3 text-sm text-ink" :aria-label="'{{ __('ui.sessions.day_date') }} ' + (i + 1)">
                                </div>
                                <input type="time" required :name="`days[${i}][starts_at]`" aria-label="{{ __('ui.sessions.day_from') }}" x-model="day.starts_at" class="block h-10 w-full rounded-sm border border-line bg-surface px-2 text-sm text-ink" :aria-label="'{{ __('ui.sessions.day_from') }} ' + (i + 1)">
                                <input type="time" required :name="`days[${i}][ends_at]`" aria-label="{{ __('ui.sessions.day_to') }}" x-model="day.ends_at" class="block h-10 w-full rounded-sm border border-line bg-surface px-2 text-sm text-ink" :aria-label="'{{ __('ui.sessions.day_to') }} ' + (i + 1)">
                                <button type="button" class="grid h-10 w-10 cursor-pointer place-items-center rounded-sm bg-danger text-white hover:opacity-90" x-on:click="removeDay(i)" :aria-label="'{{ __('ui.sessions.remove_day') }} ' + day.date"><i class="la la-times" aria-hidden="true"></i></button>
                            </div>
                        </template>
                    </div>
                    @error('days')<p class="mt-2 text-xs font-bold text-danger-text" role="alert"><x-ui.icon name="exclamation-circle" /> {{ $message }}</p>@enderror
                    @error('days.*')<p class="mt-2 text-xs font-bold text-danger-text" role="alert"><x-ui.icon name="exclamation-circle" /> {{ $message }}</p>@enderror
                </div>
            </div>

            {{-- location and trainer --}}
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.field :label="__('ui.sessions.f_location')" name="location"><x-ui.input name="location" :value="$field('location')" :placeholder="__('ui.sform.location_placeholder')" /></x-ui.field>
                <div x-data="trainerPicker({ trainers: @js($trainerRows), selected: @js((string) $field('trainer_id')) })" x-on:trainer-added.window="add($event.detail)" class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <label for="trainer-search" class="block text-sm font-bold text-ink">{{ __('ui.sessions.f_trainer') }}<span class="text-danger-text" aria-hidden="true"> *</span></label>
                        <button type="button" class="cursor-pointer text-xs font-bold text-link hover:underline" x-on:click="$dispatch('open-modal-quick-trainer')"><i class="la la-plus" aria-hidden="true"></i> {{ __('ui.sform.add_trainer') }}</button>
                    </div>
                    <input type="hidden" name="trainer_id" :value="selected">
                    <div class="relative" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                        <input id="trainer-search" type="text" role="combobox" aria-autocomplete="list" aria-controls="trainer-list" :aria-expanded="open.toString()" autocomplete="off" x-model="query" x-on:focus="open = true" x-on:input="selected = ''; open = true"
                               placeholder="{{ __('ui.sform.select_trainer') }}"
                               class="block h-10 w-full rounded-sm border bg-surface px-3 text-sm text-ink {{ $errors->has('trainer_id') ? 'border-danger' : 'border-line hover:border-muted' }}" @if($errors->has('trainer_id')) aria-invalid="true" @endif>
                        <ul id="trainer-list" role="listbox" x-show="open" x-cloak class="dialog-panel absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-md border border-line bg-surface py-1 shadow-popover">
                            <template x-for="t in filtered" :key="t.id">
                                <li role="option" :aria-selected="(t.id === selected).toString()" tabindex="0" class="cursor-pointer px-3 py-2 text-sm text-ink hover:bg-surface-2 focus:bg-surface-2" :class="t.id === selected ? 'font-bold' : ''"
                                    x-on:click="pick(t)" x-on:keydown.enter.prevent="pick(t)" x-text="t.label"></li>
                            </template>
                            <li x-show="!filtered.length" class="px-3 py-2 text-sm text-muted">{{ __('ui.sform.no_trainer_found') }}</li>
                        </ul>
                    </div>
                    @error('trainer_id')<p class="text-xs font-bold text-danger-text" role="alert"><x-ui.icon name="exclamation-circle" /> {{ $message }}</p>@enderror
                </div>
            </div>

            @foreach(['description' => 3, 'outline' => 4, 'summary' => 3] as $text => $rows)
                <x-ui.field :label="__('ui.sessions.f_'.$text)" :name="$text"><x-ui.textarea :name="$text" :rows="$rows">{{ $field($text) }}</x-ui.textarea></x-ui.field>
            @endforeach

            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="mandatory" value="1" class="mt-1" @checked(old('mandatory', $session->mandatory))><span><span class="font-bold text-ink">{{ __('ui.sessions.f_mandatory') }}</span><span class="block text-xs text-muted">{{ __('ui.sessions.f_mandatory_hint') }}</span></span></label>
            @if($editing)
                <x-ui.field :label="__('ui.sessions.f_status')" name="status" class="max-w-xs">
                    <x-ui.select name="status">@foreach(['published', 'draft', 'cancelled'] as $st)<option value="{{ $st }}" @selected(old('status', $session->status) === $st)>{{ __('ui.sessions.status_'.$st) }}</option>@endforeach</x-ui.select>
                </x-ui.field>
            @endif

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" icon="save">{{ $editing ? __('ui.sform.update') : __('ui.sform.create_btn') }}</x-ui.button>
                <x-ui.button :href="$editing ? route('sessions.show', $session->id) : route('sessions.index')" variant="outline" icon="times">{{ __('ui.common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if($editing)
        <form method="post" action="{{ route('sessions.destroy', $session->id) }}" onsubmit="return confirm(@js(__('ui.sessions.delete_confirm')))">
            @csrf @method('DELETE')
            <x-ui.button type="submit" variant="outline" size="sm" icon="trash">{{ __('ui.sessions.delete') }}</x-ui.button>
        </form>
    @endif
</div>

{{-- quick add trainer: saved at once, then chosen in the form (outside the main form on purpose) --}}
<x-ui.modal name="quick-trainer" :title="__('ui.sform.add_trainer')">
    <form x-data="quickTrainer({ url: @js(route('sessions.trainers.store')), token: @js(csrf_token()), fallback: @js(__('ui.sform.err_trainer')) })" x-on:submit.prevent="save()" class="space-y-3">
        <div x-show="errors.length" x-cloak class="rounded-sm bg-danger-bg p-3 text-sm text-danger-text" role="alert"><ul class="list-disc ps-5"><template x-for="e in errors" :key="e"><li x-text="e"></li></template></ul></div>
        <x-ui.field :label="__('ui.sessions.tr_name')" name="qt_name" required><x-ui.input name="qt_name" x-model="form.name" required placeholder="{{ __('ui.sform.tr_name_placeholder') }}" /></x-ui.field>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.field :label="__('ui.sessions.tr_type')" name="qt_type" required><x-ui.select name="qt_type" x-model="form.type" required><option value="internal">{{ __('ui.sessions.type_internal') }}</option><option value="external">{{ __('ui.sessions.type_external') }}</option></x-ui.select></x-ui.field>
            <x-ui.field :label="__('ui.sessions.tr_status')" name="qt_status" required><x-ui.select name="qt_status" x-model="form.status" required><option value="1">{{ __('ui.sessions.tr_active') }}</option><option value="0">{{ __('ui.sessions.tr_inactive') }}</option></x-ui.select></x-ui.field>
        </div>
        <x-ui.field :label="__('ui.sessions.tr_email')" name="qt_email" :hint="__('ui.sform.tr_email_hint')"><x-ui.input type="email" name="qt_email" x-model="form.email" x-bind:required="form.type === 'internal'" placeholder="trainer@example.com" /></x-ui.field>
        <x-ui.field :label="__('ui.sform.tr_designation')" name="qt_designation"><x-ui.input name="qt_designation" x-model="form.designation" /></x-ui.field>
        <x-ui.field :label="__('ui.sessions.tr_institute')" name="qt_institute"><x-ui.input name="qt_institute" x-model="form.institute" placeholder="{{ __('ui.sessions.tr_institute_placeholder') }}" /></x-ui.field>
        <div class="flex justify-end gap-2">
            <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal-quick-trainer')">{{ __('ui.common.cancel') }}</x-ui.button>
            <x-ui.button type="submit" size="sm" icon="save" x-bind:disabled="busy" data-keep-enabled>{{ __('ui.sform.tr_save') }}</x-ui.button>
        </div>
    </form>
</x-ui.modal>

@once
<script>
    document.addEventListener('alpine:init', () => {
        // the date range picker that writes one row per day (11:00 to 17:00 until changed)
        window.Alpine.data('sessionForm', (cfg) => ({
            days: cfg.days || [], picker: null,
            get empty() { return @js(__('ui.sform.no_days_yet')); },
            weekday(date) { return date ? new Date(date + 'T00:00:00').toLocaleDateString(cfg.locale === 'bn' ? 'bn-BD' : 'en-US', { weekday: 'short' }) : ''; },
            fmt(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
            init() {
                const boot = () => this.boot();
                typeof flatpickr === 'undefined' ? window.addEventListener('load', boot) : boot();
            },
            boot() {
                if (typeof flatpickr === 'undefined') return;
                const dates = this.days.map((d) => d.date).filter(Boolean).sort();
                this.picker = flatpickr(this.$refs.range, {
                    mode: 'range', dateFormat: 'Y-m-d', defaultDate: dates.length ? [dates[0], dates[dates.length - 1]] : null,
                    onChange: (selected) => { if (selected.length) this.generate(selected[0], selected[selected.length - 1]); },
                });
            },
            generate(from, to) {
                const keep = Object.fromEntries(this.days.map((d) => [d.date, d]));
                const rows = [];
                for (const d = new Date(from); d <= to; d.setDate(d.getDate() + 1)) {
                    const date = this.fmt(d);
                    rows.push(keep[date] || { date, starts_at: cfg.start, ends_at: cfg.end });
                }
                this.days = rows;
            },
            removeDay(i) {
                this.days.splice(i, 1);
                if (!this.days.length && this.picker) this.picker.clear();
            },
        }));

        // a searchable trainer list that keeps the chosen id in a hidden field
        window.Alpine.data('trainerPicker', (cfg) => ({
            trainers: cfg.trainers, selected: cfg.selected || '', query: '', open: false,
            init() { const t = this.trainers.find((x) => x.id === this.selected); this.query = t ? t.label : ''; },
            get filtered() {
                const q = this.query.trim().toLowerCase();
                const current = this.trainers.find((x) => x.id === this.selected);
                return !q || (current && current.label.toLowerCase() === q) ? this.trainers : this.trainers.filter((t) => t.label.toLowerCase().includes(q));
            },
            pick(t) { this.selected = t.id; this.query = t.label; this.open = false; },
            add(t) { this.trainers.push(t); this.trainers.sort((a, b) => a.label.localeCompare(b.label)); this.pick(t); },
        }));

        // the quick add trainer pop-up
        window.Alpine.data('quickTrainer', (cfg) => ({
            form: { name: '', type: 'external', status: '1', email: '', institute: '', designation: '' }, errors: [], busy: false,
            async save() {
                this.busy = true; this.errors = [];
                try {
                    const res = await fetch(cfg.url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(this.form) });
                    const body = await res.json().catch(() => ({}));
                    if (res.ok && body.trainer) {
                        const t = body.trainer;
                        this.$dispatch('trainer-added', { id: String(t.id), label: t.name + (t.institute ? ' - ' + t.institute : '') });
                        this.$dispatch('close-modal-quick-trainer');
                        this.form = { name: '', type: 'external', status: '1', email: '', institute: '', designation: '' };
                    } else if (res.status === 422 && body.errors) {
                        this.errors = Object.values(body.errors).flat();
                    } else {
                        this.errors = [body.message || cfg.fallback];
                    }
                } catch (e) { this.errors = [cfg.fallback]; }
                this.busy = false;
            },
        }));
    });
</script>
@endonce
@endsection
