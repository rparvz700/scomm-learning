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
                <button type="button" class="cursor-pointer text-muted hover:text-ink" x-on:click="dismissCheckin()" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" class="text-xl" /></button>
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

    {{-- pending list --}}
    <div x-show="!live && pending.length" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="nudge-pending-title" x-on:keydown.escape.window="closePending()">
        <div class="dialog-backdrop absolute inset-0" x-on:click="closePending()"></div>
        <div x-show="!live && pending.length" x-trap.noscroll="!live && pending.length > 0" class="dialog-panel relative w-full max-w-md rounded-md border border-line bg-surface shadow-popover">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 id="nudge-pending-title" class="text-lg font-bold text-ink">{{ __('ui.nudge.title') }}</h2>
                <button type="button" class="cursor-pointer text-muted hover:text-ink" x-on:click="closePending()" aria-label="{{ __('ui.common.close') }}"><x-ui.icon name="times" class="text-xl" /></button>
            </div>
            <div class="space-y-3 p-4">
                <ul class="space-y-2">
                    <template x-for="item in pending" :key="item.href + item.label">
                        <li><a :href="item.href" class="flex items-start gap-3 rounded-md border border-line p-3 hover:bg-surface-alt"><span class="mt-0.5" :class="item.urgent ? 'text-danger' : 'text-link'" aria-hidden="true"><i class="la la-exclamation-circle"></i></span><span class="text-sm text-ink" x-text="item.label"></span></a></li>
                    </template>
                </ul>
                <p class="text-sm text-muted" x-show="more > 0" x-text="@js(__('ui.nudge.more')).replace(':count', more)"></p>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button type="button" variant="ghost" size="sm" x-on:click="snooze()">{{ __('ui.nudge.snooze') }}</x-ui.button>
                    <x-ui.button :href="route('enrolled_courses')" size="sm">{{ __('ui.nudge.see_all') }}</x-ui.button>
                </div>
            </div>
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
