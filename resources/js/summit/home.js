// Home page motion: a banner carousel, count-up numbers and reveal-on-scroll. Everything is skipped for people who prefer reduced motion,
// and the server renders the final numbers and visible content, so nothing depends on this file.
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export default function registerHome(Alpine) {
    // Banner carousel: crossfading slides, auto-advance tied to the progress bar animation (so pausing the animation pauses the carousel)
    Alpine.data('heroCarousel', (count) => ({
        index: 0,
        count,
        playing: !reduced(),
        paused: false,
        touchX: null,
        go(i) { this.index = (i + this.count) % this.count; },
        next() { this.go(this.index + 1); },
        prev() { this.go(this.index - 1); },
        toggle() { this.playing = !this.playing; },
        advance() { if (this.playing && !this.paused) this.next(); },
        swipeStart(e) { this.touchX = e.changedTouches[0].clientX; },
        swipeEnd(e) {
            if (this.touchX === null) return;
            const dx = e.changedTouches[0].clientX - this.touchX;
            this.touchX = null;
            if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev();
        },
    }));

    // A number that counts up when it is first seen (or each time its slide becomes active). `auto` = start when scrolled into view.
    Alpine.data('countUp', (target, decimals = 0, duration = 1700, auto = true) => ({
        value: target,
        frame: null,
        init() {
            if (reduced() || !auto) return;
            this.value = 0;
            if (!('IntersectionObserver' in window)) { this.value = target; return; }
            const io = new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) { io.disconnect(); this.replay(); }
            }, { threshold: 0.4 });
            io.observe(this.$el);
        },
        replay() {
            if (reduced()) { this.value = target; return; }
            cancelAnimationFrame(this.frame);
            const start = performance.now();
            const step = (now) => {
                const p = Math.min(1, (now - start) / duration);
                this.value = target * (1 - Math.pow(1 - p, 3));
                this.frame = p < 1 ? requestAnimationFrame(step) : null;
                if (p >= 1) this.value = target;
            };
            this.value = 0;
            this.frame = requestAnimationFrame(step);
        },
        get display() {
            return Number(this.value).toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        },
    }));

    // x-reveal="120": fade and slide up when scrolled into view (the number is a delay in ms)
    Alpine.directive('reveal', (el, { expression }, { cleanup }) => {
        if (reduced() || !('IntersectionObserver' in window)) return;
        el.classList.add('hm-reveal');
        const delay = parseInt(expression || '0', 10);
        if (delay) el.style.transitionDelay = `${delay}ms`;
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { el.classList.add('is-in'); io.unobserve(el); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        io.observe(el);
        cleanup(() => io.disconnect());
    });
}
