@extends('themes.summit.layouts.app')
@section('title', __('ui.ann.interest_title'))
@section('content')
@php
    $a = $announcement;
    $left = $a->seatsLeft();
    $badge = ['interested' => 'info', 'approved' => 'success', 'waitlisted' => 'warning', 'declined' => 'neutral', 'withdrawn' => 'neutral'];
@endphp
<div class="container-page max-w-6xl space-y-4 py-6">
    @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'interest'])

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">
            <x-ui.badge :variant="$a->status === 'open' ? ($a->isOpen() ? 'success' : 'warning') : 'neutral'">{{ $a->status === 'open' && ! $a->isOpen() ? __('ui.ann.state_closed') : __('ui.ann.state_'.$a->status) }}</x-ui.badge>
            {{ $a->isOpen() ? __('ui.ann.closes_at', ['when' => $a->closes_at->translatedFormat('j M Y, H:i')]) : __('ui.ann.closed_at', ['when' => $a->closes_at->translatedFormat('j M Y, H:i')]) }}
        </p>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm font-bold text-heading" aria-live="polite"><x-ui.icon name="chair" /> @if($a->seats !== null){{ __('ui.ann.seats_taken', ['taken' => (int) ($counts['approved'] ?? 0), 'seats' => $a->seats]) }}@else{{ __('ui.ann.seats_taken_free', ['taken' => (int) ($counts['approved'] ?? 0)]) }}@endif</p>
            <x-ui.button :href="route('sessions.interests.export', $session->id)" variant="outline" size="sm" icon="download">CSV</x-ui.button>
            <x-ui.button :href="route('sessions.announce', $session->id)" variant="outline" size="sm" icon="edit">{{ __('ui.ann.edit_announcement') }}</x-ui.button>
        </div>
    </div>

    {{-- status filter --}}
    <nav class="flex flex-wrap gap-2" aria-label="{{ __('ui.learning.status') }}">
        <a href="{{ route('sessions.interests', ['id' => $session->id] + array_filter(['q' => request('q')])) }}" @class(['rounded-sm border px-3 py-1.5 text-sm font-bold', 'border-brand bg-brand text-on-brand' => ! $status, 'border-line hover:bg-surface-2' => $status])>{{ __('ui.ann.all') }} ({{ $counts->sum() }})</a>
        @foreach(['interested', 'waitlisted', 'approved', 'declined', 'withdrawn'] as $st)
            <a href="{{ route('sessions.interests', ['id' => $session->id] + array_filter(['status' => $st, 'q' => request('q')])) }}" @class(['rounded-sm border px-3 py-1.5 text-sm font-bold', 'border-brand bg-brand text-on-brand' => $status === $st, 'border-line hover:bg-surface-2' => $status !== $st])>{{ __('ui.ann.state_'.$st) }} ({{ (int) ($counts[$st] ?? 0) }})</a>
        @endforeach
    </nav>

    <div data-live-table class="space-y-4" x-data="{ all: false }">
        <x-ui.table-search :total="$interests->total()" />
        <form method="post" action="{{ route('sessions.interests.decide', $session->id) }}" class="space-y-3">@csrf
            <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface p-3">
                <input type="text" name="note" maxlength="500" placeholder="{{ __('ui.ann.note_placeholder') }}" aria-label="{{ __('ui.ann.note_placeholder') }}" class="h-9 min-w-56 flex-1 rounded-sm border border-line bg-surface px-3 text-sm text-ink">
                <x-ui.button type="submit" name="action" value="approve" size="sm" icon="check" data-keep-enabled>{{ __('ui.ann.approve') }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="waitlist" size="sm" variant="outline" icon="clock" data-keep-enabled>{{ __('ui.ann.waitlist') }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="decline" size="sm" variant="outline" icon="times" data-keep-enabled>{{ __('ui.ann.decline') }}</x-ui.button>
            </div>
            @error('ids')<p class="text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
            <div class="overflow-x-auto"><table class="table-ui">
                <thead><tr>
                    <th class="w-10"><input type="checkbox" x-model="all" x-on:change="document.querySelectorAll('.pick').forEach(c => c.checked = all)" aria-label="{{ __('ui.outline.select_all') }}"></th>
                    <th scope="col">{{ __('ui.learning.person') }}</th><th scope="col">{{ __('ui.org.department') }}</th><th scope="col">{{ __('ui.ann.when') }}</th><th scope="col">{{ __('ui.ann.note') }}</th><th scope="col">{{ __('ui.learning.status') }}</th>
                </tr></thead>
                <tbody>
                @forelse($interests as $i)
                    <tr>
                        <td><input type="checkbox" class="pick" name="ids[]" value="{{ $i->id }}" aria-label="{{ $i->user->name }}"></td>
                        <td><span class="font-bold">{{ $i->user->name }}</span><br><span class="text-xs text-muted">{{ $i->user->email }} {{ $i->user->emp_id }}</span></td>
                        <td>{{ $departments[$i->user->getAttribute('department_id')] ?? '' }}<span class="block text-xs text-muted">{{ $i->user->company_name }}</span></td>
                        <td class="whitespace-nowrap">{{ $i->created_at?->translatedFormat('j M, H:i') }}@if($i->source !== 'self')<span class="block text-xs text-muted">{{ __('ui.ann.source_'.$i->source) }}</span>@endif</td>
                        <td class="max-w-xs text-sm">{{ $i->note }}@if($i->lnd_note)<span class="block text-xs text-muted">→ {{ $i->lnd_note }}</span>@endif</td>
                        <td><x-ui.badge :variant="$badge[$i->status] ?? 'neutral'">{{ __('ui.ann.state_'.$i->status) }}</x-ui.badge></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-ui.empty-state icon="hand-paper" :title="request('q') ? __('ui.table.empty_search') : __('ui.ann.interest_none')" /></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </form>
        {{ $interests->links() }}
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-ui.card class="space-y-3">
            <div><h2 class="text-lg font-bold text-heading">{{ __('ui.ann.add_title') }}</h2><p class="text-xs text-muted">{{ __('ui.ann.add_hint') }}</p></div>
            <form method="post" action="{{ route('sessions.interests.add', $session->id) }}" class="space-y-3">@csrf
                <x-ui.field name="people" :label="__('ui.ann.people')" :hint="__('ui.ann.people_hint')"><x-ui.textarea name="people" rows="3" required>{{ old('people') }}</x-ui.textarea></x-ui.field>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.select name="status" class="!w-auto" aria-label="{{ __('ui.learning.status') }}"><option value="waitlisted">{{ __('ui.ann.state_waitlisted') }}</option><option value="approved">{{ __('ui.ann.state_approved') }}</option></x-ui.select>
                    <x-ui.button type="submit" size="sm" icon="plus">{{ __('ui.ann.add') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <div><h2 class="text-lg font-bold text-heading">{{ __('ui.ann.pool_title') }}</h2><p class="text-xs text-muted">{{ __('ui.ann.pool_hint', ['title' => $session->title]) }}</p></div>
            @if($pool->isEmpty())
                <p class="text-sm text-muted">{{ __('ui.ann.pool_none') }}</p>
            @else
                <form method="post" action="{{ route('sessions.interests.pool', $session->id) }}" class="space-y-3">@csrf
                    <ul class="max-h-60 space-y-1 overflow-auto">@foreach($pool as $p)
                        <li><label class="flex items-start gap-2 text-sm"><input type="checkbox" name="ids[]" value="{{ $p->id }}" class="mt-1"><span><span class="font-bold">{{ $p->user->name }}</span> <span class="text-xs text-muted">{{ $p->user->email }} · {{ __('ui.ann.pool_from', ['batch' => $p->session?->batch_no ?: $p->session?->starts_at?->format('M Y'), 'since' => $p->created_at?->diffForHumans()]) }}</span></span></label></li>
                    @endforeach</ul>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.select name="status" class="!w-auto" aria-label="{{ __('ui.learning.status') }}"><option value="waitlisted">{{ __('ui.ann.state_waitlisted') }}</option><option value="approved">{{ __('ui.ann.state_approved') }}</option></x-ui.select>
                        <x-ui.button type="submit" size="sm" icon="user-plus">{{ __('ui.ann.pool_add') }}</x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.card>
    </div>
</div>
@endsection
