@props(['courses', 'mandatoryIds' => []])
{{-- Cover-flow carousel of the courses on this page: the front cover faces you, the others lean away on both sides. Swipe on a phone, side buttons or arrow keys on a computer. --}}
@php $n = $courses->count(); @endphp
<div class="cf" x-data="courseFlow({{ $n }})" x-effect="view === 'flow' && $nextTick(() => measure())" :style="'--cw:' + w + 'px'"
     role="group" aria-roledescription="carousel" aria-label="{{ __('ui.catalogue.view_flow') }}">
    <div class="cf-stage" x-ref="stage" tabindex="0" x-on:keydown="key($event)" x-on:pointerdown="press($event)" x-on:pointerup="release($event)" x-on:pointercancel="down = false">
        @foreach($courses as $i => $course)
            @php $img = media_image_uri($course->media); @endphp
            <a href="{{ route('course', $course->slug) }}" class="cf-item" :class="active === {{ $i }} ? '' : 'is-side'" draggable="false" :style="st({{ $i }})" x-on:click="tap($event, {{ $i }})"
               :tabindex="active === {{ $i }} ? 0 : -1" aria-label="{{ $course->title }}" :aria-current="active === {{ $i }} ? 'true' : 'false'">
                <span class="cf-face"><x-ui.icon name="graduation-cap" class="cf-ph" /><img src="{{ $img->image_md }}" alt="" width="480" height="300" draggable="false" loading="{{ $i < 5 ? 'eager' : 'lazy' }}" decoding="async" onerror="this.remove()"><span class="cf-shade"></span></span>
                <span class="cf-refl" aria-hidden="true"><img src="{{ $img->image_md }}" alt="" draggable="false" loading="lazy" decoding="async" onerror="this.remove()"></span>
            </a>
        @endforeach
    </div>

    <button type="button" class="cf-nav cf-left" x-on:click="dir > 0 ? prev() : next()" :disabled="dir > 0 ? active === 0 : active === {{ $n - 1 }}" aria-label="{{ __('ui.catalogue.flow_prev') }}"><x-ui.icon name="angle-left" /></button>
    <button type="button" class="cf-nav cf-right" x-on:click="dir > 0 ? next() : prev()" :disabled="dir > 0 ? active === {{ $n - 1 }} : active === 0" aria-label="{{ __('ui.catalogue.flow_next') }}"><x-ui.icon name="angle-right" /></button>

    <div class="cf-info" aria-live="polite">
        @foreach($courses as $i => $course)
            @php
                $desc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) ($course->description ?: $course->short_description))))), 180);
                $chips = collect(explode(',', (string) $course->benefits))->map(fn ($b) => trim($b))->filter()->take(3);
            @endphp
            <div class="cf-card" :class="active === {{ $i }} ? 'is-on' : ''" :aria-hidden="(active !== {{ $i }}).toString()">
                @if(in_array($course->id, $mandatoryIds))<x-ui.badge variant="mandatory">{{ __('ui.catalogue.mandatory') }}</x-ui.badge>@endif
                <h2 class="cf-title">{{ $course->title }}</h2>
                <p class="cf-by">{{ __('ui.catalogue.by', ['name' => $course->author->name]) }}@if($course->category) · {{ $course->category->category_name }}@endif</p>
                @if($course->rating_count)<x-ui.rating :value="$course->rating_value" :count="$course->rating_count" />@endif
                @if($desc !== '')<p class="cf-desc">{{ $desc }}</p>@endif
                @if($chips->isNotEmpty())<ul class="cf-chips">@foreach($chips as $chip)<li>{{ $chip }}</li>@endforeach</ul>@endif
                <p class="cf-meta">
                    <span><x-ui.icon name="play-circle" /> {{ __('ui.catalogue.lectures', ['count' => $course->total_lectures]) }}</span>
                    @if($course->total_quiz)<span><x-ui.icon name="question-circle" /> {{ __('ui.catalogue.flow_quizzes', ['count' => $course->total_quiz]) }}</span>@endif
                    <span><x-ui.icon name="signal" /> {{ __('ui.levels.'.(int) $course->level) }}</span>
                    @if($course->hours_to_complete)<span><x-ui.icon name="clock" /> {{ __('ui.catalogue.flow_hours', ['count' => $course->hours_to_complete]) }}</span>@endif
                </p>
            </div>
        @endforeach
    </div>
    <p class="cf-pos" x-text="(active + 1) + ' / {{ $n }}'">1 / {{ $n }}</p>
</div>

<style>
.cf{position:relative;padding-bottom:.5rem}
.cf-stage{position:relative;height:calc(1.25rem + var(--cw) * 1.1 + 4px);perspective:1200px;perspective-origin:50% 30%;overflow:hidden;touch-action:pan-y;user-select:none;-webkit-user-select:none;border-radius:var(--radius-md,.75rem)}
.cf-stage:focus-visible{box-shadow:var(--focus-ring)}
.cf-item{position:absolute;top:1.25rem;inset-inline-start:50%;width:var(--cw);margin-inline-start:calc(var(--cw) / -2);aspect-ratio:16/10;display:block;transform-style:preserve-3d;transition:transform .7s cubic-bezier(.22,.8,.3,1);will-change:transform;backface-visibility:hidden}
.cf-face{position:absolute;inset:0;overflow:hidden;border-radius:.9rem;background:var(--surface-2);box-shadow:0 10px 24px -10px rgb(0 0 0 / .6)}
.cf-face img,.cf-refl img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none}
.cf-face img{transition:filter .6s ease}
.cf-item.is-side .cf-face img{filter:blur(2.5px)}
.cf-shade{position:absolute;inset:0;background:#070b24;opacity:0;transition:opacity .6s ease;pointer-events:none}
.cf-item.is-side .cf-shade{opacity:.62}
.cf-refl{position:absolute;inset-inline:0;top:calc(100% + 4px);height:100%;overflow:hidden;border-radius:.9rem;transform:scaleY(-1);opacity:0;transition:opacity .5s ease;-webkit-mask-image:linear-gradient(to top,rgb(0 0 0 / .4),transparent 70%);mask-image:linear-gradient(to top,rgb(0 0 0 / .4),transparent 70%);pointer-events:none}
.cf-item:not(.is-side) .cf-refl{opacity:1}
.cf-ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:3.5rem;color:var(--muted);opacity:.5}
.cf-nav{display:none;position:absolute;top:calc(1.25rem + var(--cw) * .3125);transform:translateY(-50%);z-index:40;width:3rem;height:3rem;align-items:center;justify-content:center;border-radius:9999px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:1.25rem;cursor:pointer;box-shadow:0 6px 18px -6px rgb(0 0 0 / .4);transition:transform .2s ease,opacity .2s ease}
.cf-nav:hover:not(:disabled){transform:translateY(-50%) scale(1.08)}
.cf-nav:disabled{opacity:.35;cursor:default}
.cf-left{left:.25rem}.cf-right{right:.25rem}
@media (min-width:768px){.cf-nav{display:flex}}
.cf-info{position:relative;z-index:30;display:grid;margin-top:calc(var(--cw) * -.41);pointer-events:none;text-align:center}
.cf-card{grid-area:1/1;display:flex;flex-direction:column;align-items:center;gap:.4rem;padding:0 1rem;opacity:0;visibility:hidden;transform:translateY(8px);transition:opacity .45s ease,transform .6s cubic-bezier(.2,.85,.25,1),visibility 0s linear .45s}
.cf-card.is-on{opacity:1;visibility:visible;transform:none;transition-delay:.12s,.12s,0s}
.cf-title{font-size:1.35rem;font-weight:700;line-height:1.3;color:var(--sem-heading-accent);max-width:40rem;text-shadow:0 1px 8px var(--surface)}
.cf-by{font-size:.875rem;color:var(--ink-2,var(--muted))}
.cf-desc{max-width:36rem;font-size:.875rem;line-height:1.55;color:var(--ink-2,var(--muted))}
.cf-chips{display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem;margin:0;padding:0;list-style:none}
.cf-chips li{padding:.15rem .6rem;border:1px solid var(--line);border-radius:9999px;font-size:.75rem;color:var(--muted);background:var(--surface)}
.cf-meta{display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem 1rem;font-size:.8rem;color:var(--muted)}
.cf-pos{margin-top:.75rem;text-align:center;font-size:.8rem;color:var(--muted);font-variant-numeric:tabular-nums}
@media (prefers-reduced-motion:reduce){.cf-item,.cf-card{transition:none}}
</style>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('courseFlow', (count) => ({
        active: 0, w: 300, dir: 1, down: false, sx: 0, sy: 0, moved: 0,
        init() {
            this.dir = document.documentElement.dir === 'rtl' ? -1 : 1;
            window.addEventListener('resize', () => this.measure());
            this.measure();
        },
        measure() {
            const s = this.$refs.stage;
            if (s && s.clientWidth) this.w = Math.max(230, Math.min(470, Math.round(s.clientWidth * 0.6)));
        },
        go(i) { this.active = Math.max(0, Math.min(count - 1, i)); },
        next() { this.go(this.active + 1); },
        prev() { this.go(this.active - 1); },
        key(e) {
            const f = e.key === 'ArrowRight' ? this.dir : (e.key === 'ArrowLeft' ? -this.dir : 0);
            if (!f) return;
            e.preventDefault();
            f > 0 ? this.next() : this.prev();
        },
        press(e) { this.down = true; this.sx = e.clientX; this.sy = e.clientY; this.moved = 0; },
        release(e) {
            if (!this.down) return;
            this.down = false;
            const dx = e.clientX - this.sx;
            this.moved = Math.abs(dx);
            if (this.moved > 40 && this.moved > Math.abs(e.clientY - this.sy)) { dx * this.dir < 0 ? this.next() : this.prev(); }
        },
        tap(e, i) {
            if (this.moved > 10) { e.preventDefault(); return; }
            if (i !== this.active) { e.preventDefault(); this.go(i); }
        },
        st(i) {
            const d = i - this.active, a = Math.abs(d), sg = Math.sign(d);
            const x = sg * this.dir * (this.w * 0.58 + (a - 1) * this.w * 0.2);
            const t = d === 0 ? 'translate3d(0,0,80px) rotateY(0deg)'
                : 'translate3d(' + x + 'px,0,' + (-120 - (a - 1) * 40) + 'px) rotateY(' + (-sg * this.dir * 58) + 'deg)';
            return 'transform:' + t + ';z-index:' + (20 - a) + ';opacity:' + (a > 3 ? 0 : 1) + ';pointer-events:' + (a > 3 ? 'none' : 'auto') ;
        },
    }));
});
</script>
