@props(['calendar', 'year'])
@php
    $weekdays = collect(range(0, 6))->map(fn ($i) => mb_substr(\Carbon\Carbon::create(2024, 1, 1 + $i)->translatedFormat('D'), 0, 2))->all();   // Monday first
    $total = collect($calendar)->sum(fn ($m) => collect($m['days'])->filter()->count());
@endphp
<div class="space-y-3">
    <p class="text-sm text-muted">{{ trans_choice('ui.ann.year_summary', $total, ['count' => $total, 'year' => $year]) }}</p>
    <div class="ty-grid">
        @foreach($calendar as $m)
            @php($count = collect($m['days'])->filter()->count())
            <section class="ty-month">
                <h2 class="ty-title"><a href="{{ route('sessions.team', ['month' => $m['month']->format('Y-m')]) }}">{{ $m['month']->translatedFormat('F') }}</a>@if($count)<span class="ty-count">{{ $count }}</span>@endif</h2>
                <div class="ty-cells" role="grid" aria-label="{{ $m['month']->translatedFormat('F Y') }}">
                    @foreach($weekdays as $w)<span class="ty-wd" aria-hidden="true">{{ $w }}</span>@endforeach
                    @for($i = 0; $i < $m['lead']; $i++)<span></span>@endfor
                    @foreach($m['days'] as $day => $events)
                        @if($events)
                            @php($tip = collect($events)->map(fn ($e) => $e['title'].' — '.$e['people'])->implode("\n"))
                            <a href="{{ route('sessions.team', ['month' => $m['month']->format('Y-m')]) }}" class="ty-day ty-on" title="{{ $tip }}" aria-label="{{ $day }}: {{ $tip }}">{{ $day }}</a>
                        @else
                            <span class="ty-day">{{ $day }}</span>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
<style>
.ty-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));gap:1rem}
.ty-month{border:1px solid var(--line);border-radius:10px;background:var(--surface);padding:.75rem .85rem}
.ty-title{display:flex;align-items:center;justify-content:space-between;margin:0 0 .4rem;font-size:.95rem;font-weight:700;color:var(--heading)}
.ty-title a:hover{text-decoration:underline}
.ty-count{min-width:1.35rem;padding:0 .4rem;border-radius:999px;background:var(--sem-primary);color:var(--on-brand,#fff);font-size:.7rem;line-height:1.35rem;text-align:center}
.ty-cells{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center}
.ty-wd{font-size:.65rem;font-weight:700;color:var(--muted);text-transform:uppercase}
.ty-day{display:block;padding:.18rem 0;border-radius:5px;font-size:.75rem;color:var(--ink)}
.ty-on{background:var(--sem-primary);color:var(--on-brand,#fff);font-weight:700}
a.ty-on:hover{filter:brightness(1.1)}
</style>
