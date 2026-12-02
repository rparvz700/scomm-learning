{{-- Sign-in pop-ups: a live check-in (priority, polled once a minute while a session is waiting) and a short pending list (once per sign-in). Data: App\Services\Nudges --}}
@php
    $nudgeUid = auth()->id();
    $nudgeSign = substr(sha1(session()->getId()), 0, 12);   // changes on every sign-in
@endphp
<div x-data="nudges(@js(['url' => route('nudges'), 'uid' => $nudgeUid, 'sign' => $nudgeSign, 'checkin' => App\Services\Nudges::checkinEnabled(), 'pending' => App\Services\Nudges::pendingEnabled(auth()->user()), 'token' => csrf_token()]))" x-init="start()" x-cloak>

    {{-- live check-in --}}
    <div x-show="live" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="nudge-checkin-title" x-on:keydown.escape.window="dismissCheckin()">
        <div class="dialog-backdrop absolute inset-0" x-on:click="dismissCheckin()"></div>
        <div x-show="live" x-trap.noscroll="live" class="dialog-panel relative w-full max-w-md rounded-md border border-line bg-surface shadow-popover">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 id="nudge-checkin-title" class="text-lg font-bold text-ink">{{ __('ui.sessions.checkin_title') }}</h2>
                <button type="button" class="pop-x" x-on:click="dismissCheckin()" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" /></button>
            </div>
            <form class="space-y-3 p-4" x-on:submit.prevent="submit()">
                <p class="text-base font-bold text-heading" x-text="live && live.title"></p>
                <p class="text-sm text-muted" x-show="live && live.time" x-text="live && live.time"></p>
                <p class="text-sm text-muted">{{ __('ui.sessions.checkin_hint') }}</p>
                <label class="sr-only" for="nudge-pin">PIN</label>
                <input id="nudge-pin" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" x-model="pin" x-ref="pin" class="h-12 w-full rounded-sm border border-line bg-surface px-3 text-center text-2xl tracking-widest text-ink">
                <p class="text-sm text-danger" role="alert" x-show="error" x-text="error"></p>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button type="button" variant="ghost" size="sm" x-on:click="dismissCheckin()">{{ __('ui.nudge.later') }}</x-ui.button>
                    <x-ui.button type="submit" size="sm" x-bind:disabled="busy || pin.length !== 6">{{ __('ui.sessions.check_in') }}</x-ui.button>
                </div>
            </form>
        </div>
    </div>

    {{-- pending list: a card that rises into the bottom corner (not a modal: the page stays usable behind it) --}}
    <div x-show="!live && pending.length" x-cloak role="region" aria-live="polite" aria-labelledby="nudge-pending-title" x-on:keydown.escape.window="closePending()"
         x-transition:enter="nt-enter" x-transition:enter-start="nt-from" x-transition:enter-end="nt-to" x-transition:leave="nt-leave" x-transition:leave-start="nt-to" x-transition:leave-end="nt-from"
         class="nudge-toast">
        <div class="nudge-head">
            <span class="nudge-bell" aria-hidden="true"><i class="la la-bell"></i></span>
            <h2 id="nudge-pending-title" class="nudge-title">{{ __('ui.nudge.title') }}</h2>
            <button type="button" class="pop-x" x-on:click="closePending()" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" /></button>
        </div>
        <ul class="nudge-list">
            <template x-for="item in pending" :key="item.href + item.label">
                <li><a :href="item.href" class="nudge-item"><span :class="item.urgent ? 'is-urgent' : ''" class="nudge-dot" aria-hidden="true"></span><span x-text="item.label"></span><i class="la la-angle-right nudge-go rtl:rotate-180" aria-hidden="true"></i></a></li>
            </template>
        </ul>
        <p class="nudge-more" x-show="more > 0" x-text="@js(__('ui.nudge.more')).replace(':count', more)"></p>
        <div class="nudge-actions">
            <x-ui.button type="button" variant="ghost" size="sm" x-on:click="snooze()">{{ __('ui.nudge.snooze') }}</x-ui.button>
            <x-ui.button :href="route('enrolled_courses')" size="sm">{{ __('ui.nudge.see_all') }}</x-ui.button>
        </div>
    </div>
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('nudges', (cfg) => ({
            live: null, pending: [], more: 0, pin: '', error: '', busy: false, dismissed: [], timer: null,
            get shownKey() { return 'nudge-shown-' + cfg.uid + '-' + cfg.sign; },
            get snoozeKey() { return 'nudge-snooze-' + cfg.uid; },
            today() { return new Date().toISOString().slice(0, 10); },
            start() {
                if (!cfg.checkin && !cfg.pending) return;
                this.load(false);
                document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') this.load(true); });
            },
            async load(poll) {
                clearTimeout(this.timer);
                let data;
                try {
                    const r = await fetch(cfg.url + (poll ? '?poll=1' : ''), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    if (!r.ok) return;
                    data = await r.json();
                } catch (e) { return; }
                this.show(data, poll);
                // keep asking once a minute while a session is waiting for this person; stop when none is (checked in, or the day is over)
                if (data.watching) this.timer = setTimeout(() => this.load(true), 60000);
            },
            show(data, poll) {
                const next = (data.checkins || []).find((c) => !this.dismissed.includes(c.id));
                if (next && (!this.live || this.live.id !== next.id)) {
                    this.live = next; this.pin = ''; this.error = '';
                    this.$nextTick(() => this.$refs.pin && this.$refs.pin.focus());
                } else if (!next && this.live) {
                    this.live = null;
                }
                if (!poll && !this.live && (data.pending || []).length && !sessionStorage.getItem(this.shownKey) && localStorage.getItem(this.snoozeKey) !== this.today()) {
                    this.pending = data.pending; this.more = data.more || 0;
                    sessionStorage.setItem(this.shownKey, '1');
                }
            },
            dismissCheckin() { if (this.live) this.dismissed.push(this.live.id); this.live = null; },
            closePending() { this.pending = []; },
            snooze() { localStorage.setItem(this.snoozeKey, this.today()); this.pending = []; },
            async submit() {
                if (this.busy || this.pin.length !== 6) return;
                this.busy = true; this.error = '';
                try {
                    const r = await fetch(this.live.post, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ pin: this.pin }) });
                    const body = await r.json().catch(() => ({}));
                    if (r.ok && body.ok) {
                        this.dismissed.push(this.live.id); this.live = null;
                        window.toast && window.toast(body.message, 'success');
                        this.load(false);   // the pending list, held back while the check-in was open, can show now
                    } else {
                        this.error = body.message || (body.errors && body.errors.pin && body.errors.pin[0]) || 'Error';
                    }
                } catch (e) { this.error = 'Error'; }
                this.busy = false;
            },
        }));
    });
</script>
@endonce

<style>
/* round close button for the pop-ups */
.pop-x{display:inline-grid;place-items:center;width:2rem;height:2rem;border:0;border-radius:9999px;background:var(--surface-2,#eef1f4);color:var(--muted,#5b6770);font-size:1.05rem;cursor:pointer;flex:none;transition:background-color .18s ease,color .18s ease,transform .25s cubic-bezier(.2,.8,.2,1)}
.pop-x:hover{background:var(--danger-bg,#fdecea);color:var(--danger-text,#a32d22);transform:rotate(90deg)}
.pop-x:active{transform:rotate(90deg) scale(.9)}
/* the pending list, bottom right */
.nudge-toast{position:fixed;z-index:50;inset-inline-end:1rem;bottom:1rem;width:min(24rem,calc(100vw - 2rem));padding:.9rem 1rem 1rem;border:1px solid var(--line);border-inline-start:4px solid var(--sem-primary,#2b388f);border-radius:12px;background:var(--surface);box-shadow:0 18px 44px rgb(0 0 0/.22),0 4px 12px rgb(0 0 0/.1)}
.nudge-head{display:flex;align-items:center;gap:.6rem;margin-bottom:.6rem}
.nudge-bell{display:grid;place-items:center;width:2rem;height:2rem;border-radius:9999px;background:var(--sem-primary,#2b388f);color:var(--on-brand,#fff);font-size:1.05rem}
.nudge-title{flex:1;margin:0;font-size:1rem;font-weight:800;color:var(--heading)}
.nudge-list{list-style:none;margin:0;padding:0;display:grid;gap:.4rem}   /* no scrolling: the list is short, the rest is counted in "and N more" */
.nudge-item{display:flex;align-items:center;gap:.6rem;padding:.55rem .7rem;border:1px solid var(--line);border-radius:9px;font-size:.85rem;color:var(--ink);text-decoration:none;transition:background-color .15s,border-color .15s}
.nudge-item:hover{background:var(--surface-2);border-color:var(--sem-primary,#2b388f)}   /* colour only: moving the row sideways made a scrollbar appear */
.nudge-item{min-width:0;overflow-wrap:anywhere}
.nudge-item>span:nth-child(2){flex:1}
.nudge-dot{width:.55rem;height:.55rem;border-radius:9999px;background:var(--sem-primary,#2b388f);flex:none}
.nudge-dot.is-urgent{background:var(--danger,#c0392b);box-shadow:0 0 0 3px color-mix(in srgb,var(--danger,#c0392b) 25%,transparent)}
.nudge-go{color:var(--muted);font-size:.8rem}
.nudge-more{margin:.5rem 0 0;font-size:.8rem;color:var(--muted)}
.nudge-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:.5rem;margin-top:.8rem}
/* rises from a little below, eases in; leaves the same way back down */
.nt-enter{transition:opacity .45s ease,transform .55s cubic-bezier(.16,1,.3,1)}
.nt-leave{transition:opacity .25s ease,transform .3s ease}
.nt-from{opacity:0;transform:translateY(1.75rem)}
.nt-to{opacity:1;transform:translateY(0)}
@media (prefers-reduced-motion:reduce){.nt-enter,.nt-leave,.pop-x{transition:none}.pop-x:hover{transform:none}}
</style>
