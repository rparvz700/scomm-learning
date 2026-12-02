@extends('themes.summit.layouts.app')
@section('title', __('ui.sessions.title'))
@section('content')
<div class="container-page space-y-6 py-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-heading">{{ __('ui.sessions.title') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ $manager ? __('ui.sessions.intro_all') : __('ui.sessions.intro') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @include('themes.summit.sessions._view-toggle', ['active' => 'list', 'query' => array_filter(['mine' => $manager && $mineOnly ? 1 : null])])
        </div>
    </div>

    <form method="get" class="flex flex-wrap items-center gap-3" role="search">
        <div class="flex gap-1 rounded-md border border-line p-1" role="group">
            @foreach(['upcoming', 'past'] as $tab)
                <a href="{{ route('sessions.index', array_filter(['when' => $tab, 'q' => request('q'), 'mine' => $manager && $mineOnly ? 1 : null])) }}"
                   @class(['rounded-sm px-3 py-1.5 text-sm font-bold', 'bg-brand text-on-brand' => $when === $tab, 'text-ink hover:bg-surface-alt' => $when !== $tab]) @if($when === $tab) aria-current="true" @endif>{{ __('ui.sessions.'.$tab) }}</a>
            @endforeach
        </div>
        <input type="hidden" name="when" value="{{ $when }}">
        @if($manager)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="mine" value="1" @checked($mineOnly) onchange="this.form.submit()"> {{ __('ui.sessions.only_mine') }}</label>
        @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.sessions.search') }}" aria-label="{{ __('ui.sessions.search') }}" class="min-w-56 rounded-md border border-line bg-surface px-3 py-2 text-sm">
    </form>

    @if($sessions->isEmpty())
        <x-ui.card><x-ui.empty-state icon="calendar-alt" :title="$mineOnly ? __('ui.sessions.none_mine') : __('ui.sessions.none')" /></x-ui.card>
    @else
        <form method="post" action="{{ route('sessions.bulk') }}" id="bulk" x-data="{ n: 0 }" x-on:change="n = $el.querySelectorAll('input[name=\'ids[]\']:checked').length">
        @csrf
        @if($manager && $mineOnly)<input type="hidden" name="mine" value="1">@endif
        @if($manager)
            <div class="mb-3 flex flex-wrap items-end gap-3 rounded-md border border-line bg-surface-alt p-3 text-sm">
                <label class="flex items-center gap-2 font-bold"><input type="checkbox" x-on:change="$el.closest('form').querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = $el.checked)"> {{ __('ui.sessions.select_all') }}</label>
                <label class="font-bold">{{ __('ui.sessions.bulk_action') }}
                    <select name="action" class="ms-2 h-9 rounded-sm border border-line bg-surface px-2 font-normal">
                        @foreach(['publish', 'draft', 'cancel', 'duplicate'] as $a)<option value="{{ $a }}">{{ __('ui.sessions.bulk_'.$a) }}</option>@endforeach
                    </select>
                </label>
                <label class="font-bold">{{ __('ui.sessions.bulk_shift') }}<input type="number" name="shift" min="0" max="730" value="0" class="ms-2 h-9 w-20 rounded-sm border border-line bg-surface px-2 font-normal"></label>
                <x-ui.button type="submit" size="sm" x-bind:disabled="n === 0">{{ __('ui.sessions.bulk_apply') }}</x-ui.button>
                @error('ids')<p class="w-full text-xs font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($sessions as $session)
                <x-ui.card class="flex gap-4">
                    <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-md bg-surface-alt text-center">
                        @if($session->starts_at)
                            <span class="text-xs font-bold uppercase text-muted">{{ $session->starts_at->translatedFormat('M') }}</span>
                            <span class="text-2xl font-bold leading-none text-heading">{{ $session->starts_at->format('j') }}</span>
                        @else
                            <x-ui.icon name="calendar-alt" class="text-2xl text-muted" />
                        @endif
                    </div>
                    @if($manager)<input type="checkbox" name="ids[]" value="{{ $session->id }}" class="mt-1 h-4 w-4 shrink-0" aria-label="{{ __('ui.sessions.select') }}: {{ $session->title }}">@endif
                    <div class="min-w-0 flex-1 space-y-1">
                        <h2 class="text-base font-bold text-heading"><a href="{{ route('sessions.show', $session->id) }}" class="hover:underline">{{ $session->title }}</a></h2>
                        <p class="flex flex-wrap gap-1">
                            <x-ui.badge variant="info">{{ __('ui.sessions.mode_'.$session->mode) }}</x-ui.badge>
                            @if($session->focus)<x-ui.badge>{{ $session->focus }}</x-ui.badge>@endif
                            @if($mine->has($session->id))<x-ui.badge variant="success">{{ __('ui.sessions.enrolled') }}</x-ui.badge>@endif
                            @if($session->status === 'cancelled')<x-ui.badge variant="danger">{{ __('ui.sessions.cancelled') }}</x-ui.badge>@endif
                            @if($session->status === 'draft')<x-ui.badge>{{ __('ui.sessions.draft') }}</x-ui.badge>@endif
                        </p>
                        <p class="text-xs text-muted">
                            {{ $session->starts_at?->translatedFormat('j M Y, g:i A') ?? __('ui.sessions.no_date') }}@if($session->location) · {{ $session->location }}@endif
                        </p>
                        @if($manager)<p class="text-xs text-muted">{{ trans_choice('ui.sessions.participants_n', $counts[$session->id] ?? 0, ['count' => $counts[$session->id] ?? 0]) }}</p>@endif
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        </form>
        {{ $sessions->links() }}
    @endif
</div>
@endsection
