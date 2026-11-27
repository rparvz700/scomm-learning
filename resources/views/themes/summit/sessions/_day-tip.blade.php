@props(['date', 'rows', 'column' => 3, 'row' => 0])
{{-- The details of one calendar day: every session of that day with its time, place, focus and trainer. Shown in a small panel on hover, focus or tap. --}}
@php
    $align = $column <= 1 ? 'start-0' : ($column >= 5 ? 'end-0' : 'start-1/2 -translate-x-1/2');
    $placeAbove = $row >= 3;
    $day = \Illuminate\Support\Carbon::parse($date);
@endphp
<div x-show="open" x-cloak x-transition.opacity.duration.150ms role="tooltip" id="tip-{{ $date }}"
     class="absolute z-30 max-h-[55vh] w-72 max-w-[85vw] overflow-y-auto rounded-md border border-line bg-surface p-3 text-start text-xs font-normal text-ink shadow-popover {{ $align }} {{ $placeAbove ? 'bottom-full mb-1.5' : 'top-full mt-1.5' }}">
    <p class="mb-2 text-sm font-bold text-heading">{{ $day->translatedFormat('l, j F Y') }}</p>
    <ul class="space-y-2">
        @foreach($rows as $row)
            @php($session = $row['session'])
            <li class="space-y-1 border-s-2 border-brand ps-2">
                <p class="flex items-start justify-between gap-2"><a href="{{ route('sessions.show', $session->id) }}" class="font-bold text-link hover:underline">{{ $session->title }}</a>
                    <span class="shrink-0 rounded-sm px-1.5 py-0.5 text-[10px] font-bold {{ \App\Support\Focus::css($session->focus) }}">{{ $session->focus ?: __('ui.sessions.mode_'.$session->mode) }}</span></p>
                <p class="text-muted"><x-ui.icon name="clock" /> {{ $row['time'] ? $row['time'].($row['end'] ? '–'.$row['end'] : '') : __('ui.sessions.cal_all_day') }} · {{ __('ui.sessions.mode_'.$session->mode) }}</p>
                @if($session->location)<p class="text-muted"><x-ui.icon name="map-marker-alt" /> {{ $session->location }}</p>@endif
                @if($session->trainer_name)<p class="text-muted"><x-ui.icon name="user-tie" /> {{ $session->trainer_name }}</p>@endif
                @if($session->status !== 'published')<p><x-ui.badge :variant="$session->status === 'cancelled' ? 'danger' : 'neutral'">{{ __('ui.sessions.'.($session->status === 'cancelled' ? 'cancelled' : 'draft')) }}</x-ui.badge></p>@endif
            </li>
        @endforeach
    </ul>
</div>
