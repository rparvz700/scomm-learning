@props(['slides'])
@php
    $themes = [
        'linear-gradient(120deg, #141c4f 0%, #2b388f 55%, #26a9e0 135%)',
        'linear-gradient(120deg, #0f2a5c 0%, #1f5fbf 60%, #26a9e0 135%)',
        'linear-gradient(120deg, #2b1d63 0%, #2b388f 50%, #1aa6c8 135%)',
        'linear-gradient(120deg, #0b3550 0%, #1b5fa8 55%, #37c1e6 135%)',
        'linear-gradient(120deg, #1a1f5e 0%, #3a2f9c 55%, #26a9e0 135%)',
    ];
    $total = count($slides);
@endphp
<section x-data="heroCarousel({{ $total }})" :class="{ 'hm-paused': paused }" class="relative isolate overflow-hidden bg-[#141c4f] text-white"
         role="region" aria-roledescription="carousel" aria-label="{{ __('ui.hm.banner') }}"
         x-on:mouseenter="paused = true" x-on:mouseleave="paused = false" x-on:focusin="paused = true" x-on:focusout="paused = false"
         x-on:keydown.arrow-right="next()" x-on:keydown.arrow-left="prev()" x-on:touchstart.passive="swipeStart($event)" x-on:touchend.passive="swipeEnd($event)">
    <div class="grid">
        @foreach($slides as $i => $slide)
            <article class="hm-slide hm-gradient relative col-start-1 row-start-1 overflow-hidden" :class="{ 'is-active': index === {{ $i }} }" style="background-image: {{ $themes[$i % count($themes)] }}"
                     role="group" aria-roledescription="slide" aria-label="{{ __('ui.hm.slide_n', ['n' => $i + 1, 'total' => $total]) }}" :aria-hidden="(index !== {{ $i }}).toString()" x-bind:inert="index !== {{ $i }}">
                <span class="hm-orb pointer-events-none absolute -start-24 -top-24 size-96 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></span>
                <span class="hm-orb-2 pointer-events-none absolute -bottom-32 end-10 size-[28rem] rounded-full bg-[#26a9e0]/25 blur-3xl" aria-hidden="true"></span>
                <span class="hm-orb pointer-events-none absolute end-1/3 top-10 size-40 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></span>

                <div class="container-page relative grid min-h-[27rem] items-center gap-10 py-16 sm:min-h-[31rem] lg:grid-cols-[1.25fr_.75fr]">
                    <div class="hm-stagger max-w-3xl">
                        <p style="--i: 0" class="text-sm font-bold uppercase tracking-[0.2em] text-white/70">{{ $slide['eyebrow'] }}</p>
                        @if(! empty($slide['stat']))
                            <p style="--i: 1" class="mt-3 text-7xl font-extrabold leading-none tracking-tight tabular-nums sm:text-9xl"
                               x-data="countUp({{ (int) $slide['stat']['value'] }}, 0, 1700, false)" x-effect="index === {{ $i }} && replay()"><span class="hm-shimmer" x-text="display">{{ number_format((int) $slide['stat']['value']) }}</span></p>
                            <h2 style="--i: 2" class="mt-3 text-3xl font-bold tracking-tight sm:text-5xl">{{ $slide['stat']['label'] }}</h2>
                        @elseif(! empty($slide['quote']))
                            <p style="--i: 1" class="hm-stars mt-4 flex gap-1 text-2xl text-amber-300" aria-label="{{ $slide['stars'] }} / 5">@foreach(range(1, 5) as $n)<span class="{{ $n <= $slide['stars'] ? '' : 'opacity-30' }}">★</span>@endforeach</p>
                            <h2 style="--i: 2" class="mt-3 text-3xl font-bold leading-snug tracking-tight sm:text-4xl">{{ $slide['title'] }}</h2>
                        @else
                            @if($i === 0)<h1 style="--i: 1" class="mt-3 text-5xl font-extrabold leading-[1.05] tracking-tight sm:text-7xl">{{ $slide['title'] }}</h1>
                            @else<h2 style="--i: 1" class="mt-3 text-4xl font-extrabold leading-[1.1] tracking-tight sm:text-6xl">{{ $slide['title'] }}</h2>@endif
                        @endif
                        @if(! empty($slide['text']))<p style="--i: 3" class="mt-4 max-w-2xl text-lg text-white/85 sm:text-xl">{{ $slide['text'] }}</p>@endif
                        <div style="--i: 4" class="mt-8"><a href="{{ $slide['cta']['href'] }}" class="inline-flex h-12 items-center gap-2 rounded-full bg-white px-7 text-base font-bold text-[#1b2566] shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ $slide['cta']['label'] }} <x-ui.icon name="arrow-right" class="rtl:rotate-180" /></a></div>
                    </div>
                    @if(! empty($slide['image']))
                        <div class="hm-picture hidden justify-self-end lg:block"><img src="{{ $slide['image'] }}" alt="" loading="lazy" width="480" height="270" class="w-full max-w-md rotate-2 rounded-2xl object-cover shadow-2xl ring-1 ring-white/20 transition duration-500 hover:rotate-0"></div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if($total > 1)
        <div class="absolute inset-x-0 bottom-5 z-10">
            <div class="container-page flex items-center justify-between gap-4">
                <div class="flex items-center gap-2" role="tablist" aria-label="{{ __('ui.hm.banner') }}">
                    @foreach($slides as $i => $slide)
                        <button type="button" role="tab" x-on:click="go({{ $i }})" :aria-selected="(index === {{ $i }}).toString()" aria-label="{{ __('ui.hm.slide_n', ['n' => $i + 1, 'total' => $total]) }}" class="group relative h-6 w-10 cursor-pointer">
                            <span class="absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 overflow-hidden rounded-full bg-white/30 transition-all group-hover:h-2">
                                <span class="absolute inset-0 origin-left rounded-full bg-white" :class="index === {{ $i }} && playing ? 'hm-progress-run' : ''"
                                      :style="index === {{ $i }} ? (playing ? '' : 'transform: scaleX(1)') : 'transform: scaleX(0)'" x-on:animationend="index === {{ $i }} && advance()"></span>
                            </span>
                        </button>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="prev()" class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" aria-label="{{ __('ui.hm.slide_prev') }}"><x-ui.icon name="angle-left" class="rtl:rotate-180" /></button>
                    <button type="button" x-on:click="toggle()" class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" :aria-label="playing ? '{{ __('ui.hm.slide_pause') }}' : '{{ __('ui.hm.slide_play') }}'"><i class="la" :class="playing ? 'la-pause' : 'la-play'" aria-hidden="true"></i></button>
                    <button type="button" x-on:click="next()" class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" aria-label="{{ __('ui.hm.slide_next') }}"><x-ui.icon name="angle-right" class="rtl:rotate-180" /></button>
                </div>
            </div>
        </div>
    @endif
</section>
