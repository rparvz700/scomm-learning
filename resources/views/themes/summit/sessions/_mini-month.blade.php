@props(['monthStart', 'byDate', 'keep' => [], 'list' => false, 'showYear' => false])
@php
    $first = $monthStart->copy()->startOfMonth();
    $monthKey = $first->format('Y-m');
    $inMonth = collect($byDate)->filter(fn ($rows, $date) => str_starts_with($date, $monthKey))->sortKeys();
    $total = $inMonth->sum(fn ($rows) => count($rows));
    $openMonth = route('sessions.calendar', ['view' => 'month', 'month' => $monthKey] + $keep);
    $flat = [];
    foreach ($inMonth as $date => $rows) { foreach ($rows as $row) { $flat[] = [$date, $row]; } }
    $limit = 8;
@endphp
<section class="rounded-md border border-line bg-surface p-3" aria-label="{{ $first->translatedFormat('F Y') }}">
    <h3 class="mb-2 flex items-center justify-between gap-2 text-sm font-bold text-heading">
        <a href="{{ $openMonth }}" class="hover:underline">{{ $first->translatedFormat($showYear ? 'F Y' : 'F') }}</a>
        @if($total)<span class="rounded-full bg-surface-alt px-2 py-0.5 text-xs font-normal text-muted">{{ $total }}</span>@endif
    </h3>
    <div class="grid grid-cols-7 gap-0.5 text-center text-[11px]">
        @foreach(range(0, 6) as $i)<span class="py-1 font-bold text-muted">{{ mb_substr($first->copy()->startOfWeek(\Illuminate\Support\Carbon::SUNDAY)->addDays($i)->translatedFormat('D'), 0, 2) }}</span>@endforeach
        @for($b = 0; $b < $first->dayOfWeek; $b++)<span></span>@endfor
        @for($day = $first->copy(); $day->month === $first->month; $day->addDay())
            @php($rows = $byDate[$day->toDateString()] ?? [])
            @if($rows)
                {{-- a day with sessions: the details open in a small panel (hover, keyboard focus, or a tap on touch screens) --}}
                <span class="relative" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" x-on:keydown.escape="open = false">
                    <a href="{{ $openMonth }}" data-date="{{ $day->toDateString() }}" data-count="{{ count($rows) }}" aria-describedby="tip-{{ $day->toDateString() }}"
                       x-on:focus="open = true" x-on:blur="open = false" x-on:click="if (window.matchMedia('(hover: none)').matches && !open) { $event.preventDefault(); open = true }"
                       @class(['block rounded-sm py-1 font-bold hover:underline', 'bg-info-bg text-info-text' => count($rows) === 1, 'bg-brand text-on-brand' => count($rows) > 1, 'ring-1 ring-brand' => $day->isToday()])>{{ $day->day }}</a>
                    @include('themes.summit.sessions._day-tip', ['date' => $day->toDateString(), 'rows' => $rows, 'column' => $day->dayOfWeek, 'row' => (int) floor(($first->dayOfWeek + $day->day - 1) / 7)])
                </span>
            @else
                <span @class(['py-1 text-muted', 'rounded-sm font-bold text-brand ring-1 ring-brand' => $day->isToday()])>{{ $day->day }}</span>
            @endif
        @endfor
    </div>
    @if($list)
        @php($firstRows = array_slice($flat, 0, $limit))
        @php($moreRows = array_slice($flat, $limit))
        <div x-data="{ all: false }" class="mt-3 border-t border-line pt-2 text-xs">
            @if(! $flat)
                <p class="text-muted">{{ __('ui.sessions.cal_empty') }}</p>
            @else
                <ul class="space-y-1">
                    @foreach($firstRows as [$date, $row])
                        @include('themes.summit.sessions._mini-row', ['date' => $date, 'row' => $row])
                    @endforeach
                </ul>
                @if($moreRows)
                    {{-- the rest slides open inside the same box --}}
                    <div class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" :class="all ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'" :aria-hidden="(!all).toString()">
                        <ul class="min-h-0 space-y-1 overflow-hidden" x-bind:inert="!all">
                            @foreach($moreRows as $n => [$date, $row])
                                @include('themes.summit.sessions._mini-row', ['date' => $date, 'row' => $row, 'first' => $n === 0])
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" x-on:click="all = !all" :aria-expanded="all.toString()" class="mt-1 cursor-pointer px-1.5 font-bold text-link hover:underline">
                        <span x-show="!all">{{ __('ui.sessions.cal_more', ['count' => count($moreRows)]) }}</span><span x-show="all" x-cloak>{{ __('ui.sessions.cal_less') }}</span>
                    </button>
                @endif
            @endif
        </div>
    @endif
</section>
