@props(['secondsLeft', 'limitSeconds'])
{{-- Quiz countdown: a small analog clock whose ring empties as time runs out, with the minutes and seconds beside it.
     The start value is the server's remaining time; when it reaches zero the page reloads and the server finishes the attempt. --}}
<div class="qc" role="timer" aria-live="off"
     x-data="{ total: {{ max(1, (int) $limitSeconds) }}, left: {{ max(0, (int) $secondsLeft) }}, end: 0,
        init() { this.end = Date.now() + this.left * 1000; this.tick(); setInterval(() => this.tick(), 250); },
        tick() { this.left = Math.max(0, Math.ceil((this.end - Date.now()) / 1000)); if (this.left <= 0 && !this.done) { this.done = true; setTimeout(() => location.reload(), 600); } },
        done: false,
        get t() { return String(Math.floor(this.left / 60)).padStart(2, '0') + ':' + String(this.left % 60).padStart(2, '0'); },
        get frac() { return this.left / this.total; },
        get level() { return this.left <= 60 || this.frac <= .1 ? 'danger' : (this.frac <= .25 ? 'warn' : 'ok'); } }"
     :class="'qc-' + level">
    <svg class="qc-face" viewBox="0 0 44 44" width="44" height="44" aria-hidden="true">
        <circle class="qc-bg" cx="22" cy="22" r="19" />
        <circle class="qc-ring" cx="22" cy="22" r="19" pathLength="100" :stroke-dasharray="(frac * 100) + ' 100'" transform="rotate(-90 22 22)" />
        <g class="qc-ticks"><line x1="22" y1="6.5" x2="22" y2="9" /><line x1="37.5" y1="22" x2="35" y2="22" /><line x1="22" y1="37.5" x2="22" y2="35" /><line x1="6.5" y1="22" x2="9" y2="22" /></g>
        <line class="qc-min" x1="22" y1="22" x2="22" y2="12" :style="'transform:rotate(' + (((left % 3600) / 3600) * -360) + 'deg)'" />
        <line class="qc-sec" x1="22" y1="24" x2="22" y2="9.5" :style="'transform:rotate(' + ((left % 60) * -6) + 'deg)'" />
        <circle class="qc-pin" cx="22" cy="22" r="1.8" />
    </svg>
    <span class="qc-time" x-text="t">{{ sprintf('%02d:%02d', intdiv((int) $secondsLeft, 60), (int) $secondsLeft % 60) }}</span>
    <span class="sr-only">{{ __('ui.quiz.time_left') }}</span>
</div>
<style>
.qc{--qc:#7ee2a8;display:inline-flex;align-items:center;gap:.55rem;padding:.2rem .85rem .2rem .3rem;border-radius:999px;background:rgb(255 255 255/.14);color:#fff;transition:background-color .3s}
.qc-warn{--qc:#ffc857}
.qc-danger{--qc:#ff6b6b;background:rgb(255 107 107/.22);animation:qc-throb 1s ease-in-out infinite}
.qc-bg{fill:rgb(0 0 0/.18);stroke:rgb(255 255 255/.25);stroke-width:2}
.qc-ring{fill:none;stroke:var(--qc);stroke-width:3;stroke-linecap:round;transition:stroke-dasharray .25s linear,stroke .3s}
.qc-ticks line{stroke:rgb(255 255 255/.7);stroke-width:1.4;stroke-linecap:round}
.qc-min,.qc-sec{transform-origin:22px 22px;stroke-linecap:round}
.qc-min{stroke:#fff;stroke-width:2}
.qc-sec{stroke:var(--qc);stroke-width:1.5;transition:transform .25s linear}
.qc-pin{fill:#fff}
.qc-time{font:700 1.05rem/1 ui-monospace,SFMono-Regular,Menlo,monospace;letter-spacing:.04em;min-width:3.2ch;font-variant-numeric:tabular-nums}
@keyframes qc-throb{50%{box-shadow:0 0 0 6px rgb(255 107 107/.18)}}
@media (prefers-reduced-motion:reduce){.qc-danger{animation:none}.qc-ring,.qc-sec{transition:none}}
</style>
