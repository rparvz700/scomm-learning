@props(['slides'])
@php
    $bgs = ['#2b388f', '#141c4f', '#1b2566', '#2b388f', '#141c4f'];   // flat SComm brand colours, no gradients
    $lightSlides = [];   // every slide is dark; list a slide number here to give it dark text on a light page
    $total = count($slides);
@endphp
<section x-data="heroCarousel({{ $total }})" :class="{ 'hm-paused': paused, 'hm-on-light': {{ json_encode($lightSlides) }}.includes(index) }" class="hm-root relative isolate overflow-hidden bg-[#141c4f] text-white"
         role="region" aria-roledescription="carousel" aria-label="{{ __('ui.hm.banner') }}"
         x-on:focusin="paused = true" x-on:focusout="paused = false"
         x-on:keydown.arrow-right="next()" x-on:keydown.arrow-left="prev()" x-on:touchstart.passive="swipeStart($event)" x-on:touchend.passive="swipeEnd($event)">
    <div class="grid">
        @foreach($slides as $i => $slide)
            <article class="hm-slide relative col-start-1 row-start-1 overflow-hidden {{ in_array($i % 5, $lightSlides, true) ? 'hm-light' : '' }}" :class="{ 'is-active': index === {{ $i }} }" style="background-color: {{ $bgs[$i % 5] }}"
                     role="group" aria-roledescription="slide" aria-label="{{ __('ui.hm.slide_n', ['n' => $i + 1, 'total' => $total]) }}" :aria-hidden="(index !== {{ $i }}).toString()" x-bind:inert="index !== {{ $i }}">

                <div class="hm-inner container-page relative z-[1] grid items-center gap-10 lg:grid-cols-[1.25fr_.75fr]">
                    <div class="hm-stagger max-w-3xl">
                        <p style="--i: 0" class="hm-eyebrow text-sm font-bold uppercase tracking-[0.2em] text-white/70">{{ $slide['eyebrow'] }}</p>
                        @if(! empty($slide['stat']))
                            <p style="--i: 1" class="hm-stat mt-3 font-extrabold leading-none tracking-tight tabular-nums"
                               x-data="countUp({{ (int) $slide['stat']['value'] }}, 0, 1700, false)" x-effect="index === {{ $i }} && replay()"><span class="hm-shimmer" x-text="display">{{ number_format((int) $slide['stat']['value']) }}</span></p>
                            <h2 style="--i: 2" class="hm-h2 mt-3 font-bold tracking-tight">{{ $slide['stat']['label'] }}</h2>
                        @elseif(! empty($slide['quote']))
                            <p style="--i: 1" class="hm-stars mt-4 flex gap-1 text-2xl text-amber-300" aria-label="{{ $slide['stars'] }} / 5">@foreach(range(1, 5) as $n)<span class="{{ $n <= $slide['stars'] ? '' : 'opacity-30' }}">★</span>@endforeach</p>
                            <h2 style="--i: 2" class="hm-h2 mt-3 font-bold leading-snug tracking-tight">{{ $slide['title'] }}</h2>
                        @else
                            @if($i === 0)<h1 style="--i: 1" class="hm-h1 mt-3 font-extrabold leading-[1.05] tracking-tight">{{ $slide['title'] }}</h1>
                            @else<h2 style="--i: 1" class="hm-h1 mt-3 font-extrabold leading-[1.1] tracking-tight">{{ $slide['title'] }}</h2>@endif
                        @endif
                        @if(! empty($slide['text']))<p style="--i: 3" class="hm-sub mt-4 max-w-2xl text-white/85">{{ $slide['text'] }}</p>@endif
                        <div style="--i: 4" class="hm-cta-row mt-6"><a href="{{ $slide['cta']['href'] }}" class="hm-cta inline-flex h-12 items-center gap-2 rounded-full bg-white px-7 text-base font-bold text-[#1b2566] shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ $slide['cta']['label'] }} <x-ui.icon name="arrow-right" class="rtl:rotate-180" /></a></div>
                    </div>
                    @if(! empty($slide['image']))
                        <div class="hm-picture hm-pic-wrap hidden justify-self-end lg:block"><img src="{{ $slide['image'] }}" alt="" loading="lazy" width="640" height="360" class="hm-pic3d w-full rounded-2xl object-cover shadow-2xl ring-1 ring-white/20"></div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if($total > 1)
        <div class="hm-controls absolute inset-x-0 z-10">
            <div class="container-page flex items-center justify-between gap-4">
                <div class="flex items-center gap-2" role="tablist" aria-label="{{ __('ui.hm.banner') }}">
                    @foreach($slides as $i => $slide)
                        <button type="button" role="tab" x-on:click="go({{ $i }})" :aria-selected="(index === {{ $i }}).toString()" aria-label="{{ __('ui.hm.slide_n', ['n' => $i + 1, 'total' => $total]) }}" class="hm-tab group relative h-6 w-10 cursor-pointer">
                            <span class="hm-track absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 overflow-hidden rounded-full bg-white/30 transition-all group-hover:h-2">
                                <span class="hm-fill absolute inset-0 origin-left rounded-full bg-white" :class="index === {{ $i }} && playing ? 'hm-progress-run' : ''"
                                      :style="index === {{ $i }} ? (playing ? '' : 'transform: scaleX(1)') : 'transform: scaleX(0)'" x-on:animationend="index === {{ $i }} && advance()"></span>
                            </span>
                        </button>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="prev()" class="hm-ctl flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" aria-label="{{ __('ui.hm.slide_prev') }}"><x-ui.icon name="angle-left" class="rtl:rotate-180" /></button>
                    <button type="button" x-on:click="toggle()" class="hm-ctl flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" :aria-label="playing ? '{{ __('ui.hm.slide_pause') }}' : '{{ __('ui.hm.slide_play') }}'"><i class="la" :class="playing ? 'la-pause' : 'la-play'" aria-hidden="true"></i></button>
                    <button type="button" x-on:click="next()" class="hm-ctl flex size-10 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-white/10 transition hover:bg-white/25" aria-label="{{ __('ui.hm.slide_next') }}"><x-ui.icon name="angle-right" class="rtl:rotate-180" /></button>
                </div>
            </div>
        </div>
    @endif
    <style>
    /* the carousel always fits the screen: viewport height minus the 4rem header, never taller than 46rem or shorter than 25rem */
    .hm-root{height:calc(100vh - 4rem);height:calc(100svh - 4rem);min-height:25rem;max-height:46rem}
    .hm-root>.grid{height:100%;grid-template-rows:minmax(0,1fr)}
    .hm-slide{height:100%;min-height:0}
    .hm-inner{height:100%;min-height:0;padding-top:1.5rem;padding-bottom:4.5rem}
    .hm-slide .hm-h1{font-size:clamp(1.75rem,min(8.2vw,7.4svh),4.5rem)}
    .hm-slide .hm-h2{font-size:clamp(1.5rem,min(6.4vw,5.6svh),3.25rem)}
    .hm-slide .hm-stat{font-size:clamp(3.5rem,min(18vw,15svh),8rem)}
    .hm-slide .hm-sub{font-size:clamp(.95rem,2.3svh,1.25rem);display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;overflow:hidden}
    .hm-slide .hm-eyebrow{font-size:clamp(.7rem,1.8svh,.875rem)}
    .hm-root .hm-controls{bottom:.75rem}@media (min-width:640px){.hm-root .hm-controls{bottom:1.25rem}}
    @media (max-height:640px){.hm-slide .hm-sub{display:none}.hm-cta-row{margin-top:1rem}}
    @media (max-width:480px){.hm-root .hm-tab{width:1.75rem}.hm-root .hm-ctl{width:2.25rem;height:2.25rem}}
    /* the course picture is larger and swings 10 degrees either way in 3D */
    .hm-pic-wrap{width:min(38vw,38rem);perspective:1100px}
    .hm-pic3d{transform-style:preserve-3d;animation:hm-tilt 6s ease-in-out infinite}
    @keyframes hm-tilt{0%,100%{transform:rotateY(-10deg) rotateX(2deg)}50%{transform:rotateY(10deg) rotateX(-2deg)}}
    @media (prefers-reduced-motion:reduce){.hm-pic3d{animation:none;transform:rotateY(-8deg)}}
    /* white-page slides: dark text and controls */
    @media (min-width:1024px){.hm-slide .hm-stagger{max-width:40rem}}
    .hm-light{color:#141c4f}
    .hm-light .hm-eyebrow{color:rgb(20 28 79 / .65)}
    .hm-light .hm-sub{color:rgb(20 28 79 / .8)}
    .hm-light .hm-cta{background:#1b2566;color:#fff}
    .hm-light .hm-shimmer{background-image:linear-gradient(110deg,#1b2566 30%,#6d3ee0 50%,#1b2566 70%)}
    .hm-on-light .hm-track{background:rgb(20 28 79 / .2)}
    .hm-on-light .hm-fill{background:#1b2566}
    .hm-on-light .hm-ctl{color:#141c4f;border-color:rgb(20 28 79 / .3);background:rgb(255 255 255 / .7)}
    .hm-on-light .hm-ctl:hover{background:rgb(20 28 79 / .1)}
    </style>
</section>
