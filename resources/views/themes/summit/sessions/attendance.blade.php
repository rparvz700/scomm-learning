@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
<div class="container-page space-y-6 py-6">
    @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'attendance'])

    <x-ui.card class="space-y-3">
        <div><h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.pin_title') }}</h2><p class="text-xs text-muted">{{ __('ui.sessions.pin_hint') }}</p></div>
        @if($pinLive)
            <p class="text-5xl font-bold tracking-[0.3em] text-heading" aria-live="polite">{{ $session->attendance_pin }}</p>
            <p class="text-sm text-muted">{{ __('ui.sessions.pin_valid_until', ['time' => $session->pin_generated_at->copy()->addMinutes((int) $session->pin_expiry_minutes)->translatedFormat('j M, g:i A')]) }}</p>
        @else
            <p class="text-sm text-muted">{{ __('ui.sessions.pin_none') }}</p>
        @endif
        <form method="post" action="{{ route('sessions.attendance.pin', $session->id) }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm font-bold text-ink">{{ __('ui.sessions.pin_minutes') }}<input type="number" name="minutes" min="1" max="720" value="{{ $session->pin_expiry_minutes ?: 60 }}" class="mt-1 block h-10 w-32 rounded-sm border border-line bg-surface px-3 text-sm font-normal"></label>
            <x-ui.button type="submit" size="sm">{{ __('ui.sessions.pin_generate') }}</x-ui.button>
            @if($pinLive)<button type="submit" name="action" value="clear" class="h-10 cursor-pointer rounded-sm border border-line px-3 text-sm hover:bg-surface-alt">{{ __('ui.sessions.pin_clear') }}</button>@endif
        </form>
    </x-ui.card>

    <x-ui.card class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">{{ __('ui.sessions.attendance_hint') }}</p>
            <x-ui.button :href="route('sessions.attendance.export', $session->id)" variant="outline" size="sm" icon="download">{{ __('ui.sessions.export') }}</x-ui.button>
        </div>
        <div data-live-table class="space-y-4">
    <x-ui.table-search :total="$roster->total()" />
        @if($session->days->isEmpty())
            <p class="text-sm text-muted">{{ __('ui.sessions.no_days') }}</p>
        @elseif($roster->isEmpty())
            <p class="text-sm text-muted">{{ trans_choice('ui.sessions.participants_n', 0) }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs text-muted">
                            <th class="py-2 pe-3 uppercase">{{ __('ui.sessions.col_name') }}</th>
                            @foreach($session->days as $day)
                                <th class="px-2 py-2 text-center">
                                    <span class="block uppercase">{{ $day->date->translatedFormat('j M') }}</span>
                                    <span class="mt-1 flex justify-center gap-1">
                                        <form method="post" action="{{ route('sessions.attendance.day', [$session->id, $day->id]) }}">@csrf<input type="hidden" name="present" value="1"><button class="cursor-pointer text-xs font-bold text-link hover:underline">{{ __('ui.sessions.mark_all') }}</button></form>
                                        <form method="post" action="{{ route('sessions.attendance.day', [$session->id, $day->id]) }}">@csrf<input type="hidden" name="present" value="0"><button class="cursor-pointer text-xs text-muted hover:underline">{{ __('ui.sessions.clear_all') }}</button></form>
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach($roster as $p)
                            <tr>
                                <td class="py-2 pe-3 text-ink">{{ $p->user->name }}</td>
                                @foreach($session->days as $day)
                                    @php($isPresent = $present->has($day->id.'-'.$p->user_id))
                                    <td class="px-2 py-1 text-center">
                                        <form method="post" action="{{ route('sessions.attendance.toggle', $session->id) }}">
                                            @csrf
                                            <input type="hidden" name="day" value="{{ $day->id }}"><input type="hidden" name="user" value="{{ $p->user_id }}"><input type="hidden" name="present" value="{{ $isPresent ? 0 : 1 }}">
                                            <button type="submit" @class(['h-8 w-8 cursor-pointer rounded-sm border text-sm font-bold', 'border-success-text bg-success-bg text-success-text' => $isPresent, 'border-line text-muted hover:bg-surface-alt' => ! $isPresent])
                                                aria-label="{{ $p->user->name }}, {{ $day->date->translatedFormat('j M') }}: {{ $isPresent ? __('ui.sessions.present') : __('ui.sessions.absent') }}">{{ $isPresent ? '✓' : '·' }}</button>
                                        </form>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        {{ $roster->links() }}
        </div>
    </x-ui.card>
</div>
@endsection
