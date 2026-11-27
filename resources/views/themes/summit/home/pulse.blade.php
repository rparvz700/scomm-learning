@php
    $tiles = collect($d['tiles'])->keyBy('key');
    $order = [['completed', 'tile_completed'], ['active', 'tile_active'], ['sessions', 'tile_sessions'], ['rating', 'tile_rating']];
    $circle = 339.3;   // circumference of the ring (radius 54)
    // how much of the ring is drawn: people learning = its percentage, rating = out of 5, the counts are a full circle
    $fill = fn ($key, $tile) => $key === 'active' ? max(4, min(100, (int) $tile['value'])) : ($key === 'rating' ? ($tile['extra'] ? (int) round($tile['value'] * 20) : 0) : 100);
@endphp
{{-- SComm brand colours: #00517d, #0065a7, #00aea9, #a0c0e5, #e5e6e6 --}}
<section id="pulse" aria-labelledby="h-pulse" class="hm-gradient relative isolate overflow-hidden text-white" style="background-image: linear-gradient(135deg, #00517d 0%, #0065a7 48%, #00aea9 115%)">
    <span class="hm-orb pointer-events-none absolute -end-32 -top-32 size-[32rem] rounded-full bg-[#00aea9]/30 blur-3xl" aria-hidden="true"></span>
    <span class="hm-orb-2 pointer-events-none absolute -bottom-40 start-10 size-[30rem] rounded-full bg-[#a0c0e5]/25 blur-3xl" aria-hidden="true"></span>
    <div class="container-page relative py-20 sm:py-28">
        <div class="mx-auto max-w-3xl text-center">
            <p x-reveal class="text-sm uppercase tracking-[0.25em] text-[#e5e6e6]/80">{{ __('ui.hm.pulse_sub_'.($d['scope'] === 'all' ? 'all' : 'company')) }}</p>
            <h2 id="h-pulse" x-reveal="120" class="mt-4 text-5xl font-light leading-[1.1] tracking-tight sm:text-7xl">{{ __('ui.hm.pulse_brand') }}</h2>
            <p x-reveal="220" class="mt-5 text-xl font-light text-[#e5e6e6]/90">{{ __('ui.hm.pulse_brand_note') }}</p>
        </div>

        <dl class="mt-16 grid grid-cols-2 gap-x-6 gap-y-14 lg:grid-cols-4">
            @foreach($order as $n => [$key, $label])
                @php($tile = $tiles[$key])
                @php($off = round($circle - $circle * $fill($key, $tile) / 100, 1))
                <div x-reveal="{{ 150 + $n * 140 }}" class="flex flex-col items-center text-center">
                    <div class="relative size-44 sm:size-52" aria-hidden="false">
                        <svg viewBox="0 0 120 120" class="absolute inset-0 size-full -rotate-90" aria-hidden="true">
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#a0c0e5" stroke-opacity=".35" stroke-width="2.5"/>
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#e5e6e6" stroke-width="2.5" stroke-linecap="round" class="hm-ring" style="--off: {{ $off }}"/>
                        </svg>
                        <dd class="absolute inset-0 flex items-center justify-center text-6xl font-light leading-none tabular-nums sm:text-7xl">
                            @if($key === 'rating')
                                @if($tile['extra'])<span x-data="countUp({{ (float) $tile['value'] }}, 1)" x-text="display">{{ number_format($tile['value'], 1) }}</span>@else<span class="text-[#e5e6e6]/60">—</span>@endif
                            @else
                                <span x-data="countUp({{ (int) $tile['value'] }})" x-text="display">{{ number_format($tile['value']) }}</span>@if($key === 'active')<span class="ms-1 text-3xl text-[#e5e6e6]/70 sm:text-4xl">%</span>@endif
                            @endif
                        </dd>
                    </div>
                    @if($key === 'rating' && $tile['extra'])
                        <p class="hm-stars mt-5 flex gap-1 text-lg text-[#e5e6e6]" aria-hidden="true">@foreach(range(1, 5) as $s)<span style="--s: {{ $s }}" class="{{ $s <= round($tile['value']) ? '' : 'opacity-30' }}">★</span>@endforeach</p>
                    @endif
                    <dt class="mt-5 text-xl font-normal">{{ __('ui.hm.'.$label) }}@if($key === 'rating' && $tile['extra']) <span class="text-[#e5e6e6]/70">/ 5</span>@endif</dt>
                    <p class="mt-1 text-base font-light text-[#e5e6e6]/80">
                        @if($tile['delta'])<span class="me-1 inline-block rounded-full bg-white/15 px-2.5 py-0.5 text-sm">{{ $tile['delta']['dir'] === 'up' ? '▲' : ($tile['delta']['dir'] === 'down' ? '▼' : '–') }} {{ $tile['delta']['pct'] }}%</span>{{ __('ui.hm.vs_last_month') }}
                        @elseif($key === 'rating' && $tile['extra']){{ __('ui.hm.from_ratings', ['count' => $tile['extra']]) }}
                        @elseif($key === 'active'){{ __('ui.hm.of_people', ['count' => $tile['extra'], 'total' => $d['people']]) }}
                        @else{{ __('ui.hm.this_month') }}@endif
                    </p>
                </div>
            @endforeach
        </dl>
    </div>
</section>
