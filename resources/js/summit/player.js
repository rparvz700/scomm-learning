// Lecture player v2: resume, speed memory, keyboard shortcuts, personal notes. Built on video.js (served from public/assets/plugins).
const RATE_KEY = 'summit-rate';

export default function registerPlayer(Alpine) {
    Alpine.data('lecturePlayer', (cfg) => ({
        tab: 'overview',
        notes: cfg.notes || [],
        draft: '',
        now: 0,
        player: null,
        saved: -1,
        bookmarked: !!cfg.bookmarked,

        init() {
            this.$nextTick(() => this.boot());
        },

        boot() {
            if (!cfg.video || !window.videojs) return;

            const rate = parseFloat(localStorage.getItem(RATE_KEY) || '1') || 1;
            this.player = window.videojs('lecture_video', {
                fluid: true,
                controls: true,
                playbackRates: [0.75, 1, 1.25, 1.5, 1.75, 2],
                ...cfg.video,
            });

            this.player.ready(() => {
                this.player.playbackRate(rate);
                this.player.on('ratechange', () => localStorage.setItem(RATE_KEY, String(this.player.playbackRate())));
                this.player.on('timeupdate', () => { this.now = Math.floor(this.player.currentTime() || 0); });
                this.player.on('pause', () => this.save());
                this.player.on('ended', () => { this.save(); this.tab = 'overview'; });
                this.player.one('loadedmetadata', () => this.resume());
            });

            setInterval(() => { if (this.player && !this.player.paused()) this.save(); }, 15000);
            document.addEventListener('visibilitychange', () => { if (document.hidden) this.save(true); });
            window.addEventListener('pagehide', () => this.save(true));
            window.addEventListener('keydown', (e) => this.key(e));
        },

        resume() {
            const dur = this.player.duration() || 0;
            if (cfg.position > 5 && (!dur || cfg.position < dur - 10)) {
                this.player.currentTime(cfg.position);
                window.toast(cfg.labels.resume.replace(':time', this.fmt(cfg.position)));
            }
        },

        save(beacon = false) {
            if (!this.player || !cfg.progressUrl) return;
            const position = Math.floor(this.player.currentTime() || 0);
            if (position === this.saved || position < 1) return;
            this.saved = position;
            const duration = Math.floor(this.player.duration() || 0);

            if (beacon && navigator.sendBeacon) {
                const body = new FormData();
                body.append('_token', cfg.token);
                body.append('position', position);
                body.append('duration', duration);
                navigator.sendBeacon(cfg.progressUrl, body);
                return;
            }
            this.post(cfg.progressUrl, { position, duration }).catch(() => {});
        },

        key(e) {
            if (!this.player || e.ctrlKey || e.metaKey || e.altKey) return;
            const t = e.target;
            if (t && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName))) return;
            const k = e.key.toLowerCase();
            const rates = [0.75, 1, 1.25, 1.5, 1.75, 2];
            if (k === ' ' || k === 'k') { e.preventDefault(); this.player.paused() ? this.player.play() : this.player.pause(); }
            else if (k === 'j') this.player.currentTime(Math.max(0, this.player.currentTime() - 10));
            else if (k === 'l') this.player.currentTime(this.player.currentTime() + 10);
            else if (k === 'm') this.player.muted(!this.player.muted());
            else if (k === 'f') this.player.isFullscreen() ? this.player.exitFullscreen() : this.player.requestFullscreen();
            else if (e.key === '>' || e.key === '<') {
                const i = rates.indexOf(this.player.playbackRate());
                const next = rates[Math.min(rates.length - 1, Math.max(0, (i < 0 ? 1 : i) + (e.key === '>' ? 1 : -1)))];
                this.player.playbackRate(next);
            }
        },

        async toggleBookmark() {
            const res = await this.post(cfg.bookmarkUrl, {});
            if (res.ok) this.bookmarked = (await res.json()).bookmarked;
        },

        seek(seconds) { if (this.player) { this.player.currentTime(seconds); this.player.play(); } },

        fmt(s) {
            s = Math.max(0, Math.floor(s));
            const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
            return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(sec).padStart(2, '0');
        },

        async addNote() {
            const body = this.draft.trim();
            if (!body) return;
            const position = this.player ? Math.floor(this.player.currentTime() || 0) : 0;
            const res = await this.post(cfg.noteUrl, { position, body });
            if (res.ok) {
                this.notes.push(await res.json());
                this.notes.sort((a, b) => a.position - b.position);
                this.draft = '';
            }
        },

        async removeNote(note) {
            const res = await fetch(cfg.noteDeleteUrl.replace('__ID__', note.id), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': cfg.token, Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (res.ok) this.notes = this.notes.filter((n) => n.id !== note.id);
        },

        post(url, data) {
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.token, Accept: 'application/json' },
                body: JSON.stringify(data),
                credentials: 'same-origin',
            });
        },
    }));
}
