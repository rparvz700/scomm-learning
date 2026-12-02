<div class="ss relative mx-auto w-full max-w-2xl" :class="open ? 'is-open' : ''" x-data="{ focus: false, open: false, t: null, box: '',
        small() { return window.matchMedia('(max-width: 639px)').matches; },
        expand(e) { if (this.small() && !this.open) { e.preventDefault(); this.open = true; this.calc(); this.$nextTick(() => this.$refs.q.focus()); } },
        calc() { if (!this.small()) { this.box = ''; return; } const r = this.$el.getBoundingClientRect(); this.box = 'position:fixed;top:' + r.top + 'px;height:' + r.height + 'px;transform:none;' + (this.open ? 'left:16px;width:' + (window.innerWidth - 32) + 'px;' : 'left:' + r.left + 'px;width:' + r.width + 'px;'); },
        leave() { clearTimeout(this.t); this.t = setTimeout(() => { if (!this.$el.contains(document.activeElement)) { this.open = false; this.focus = false; this.calc(); } }, 160); } }"
     x-on:click.outside="focus = false; open = false; calc()" x-on:keydown.escape="focus = false; open = false; calc(); $refs.q.blur()" x-on:focusout="leave()" x-init="calc(); window.addEventListener('resize', () => calc())">
    <form wire:submit="submit" role="search" :style="box" class="ss-form flex overflow-hidden rounded-full bg-surface text-ink">
        <label for="shell-search" class="sr-only">{{ __('ui.search.label') }}</label>
        <input id="shell-search" x-ref="q" type="search" wire:model.live.debounce.250ms="query" x-on:focus="focus = true" autocomplete="off"
               placeholder="{{ __('ui.search.placeholder') }}"
               class="ss-input min-w-0 flex-1 bg-transparent px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:shadow-none">
        <button type="submit" x-on:click="expand($event)" class="ss-btn cursor-pointer bg-blue-500 px-4 text-lg text-navy-900 hover:bg-blue-300" aria-label="{{ __('ui.search.label') }}"><i class="la la-search" aria-hidden="true"></i></button>
    </form>

    @if(mb_strlen(trim($query)) >= 2)
        <div x-show="focus" x-cloak class="absolute inset-x-0 top-full z-40 mt-2 overflow-hidden rounded-md border border-line bg-surface text-ink shadow-popover">
            @forelse($this->suggestions as $course)
                <a href="{{ route('course', $course->slug) }}" class="flex items-center gap-3 border-b border-line-2 px-4 py-2.5 text-sm hover:bg-surface-2">
                    <i class="la la-graduation-cap text-muted" aria-hidden="true"></i>
                    <span class="truncate">{{ $course->title }}</span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-muted">{{ __('ui.search.no_results', ['query' => $query]) }}</p>
            @endforelse
            @if($this->suggestions->isNotEmpty())
                <a href="{{ route('courses', ['q' => $query]) }}" class="block px-4 py-2.5 text-sm font-bold text-link hover:bg-surface-2">{{ __('ui.search.see_all', ['query' => $query]) }}</a>
            @endif
        </div>
    @endif
</div>

<style>
/* phones: the search is a round icon button that grows over the header when tapped and shrinks back when left */
@media (max-width:639px){
  .ss{position:relative;margin:0;width:2.5rem;height:2.5rem;flex:none}
  .ss-form{position:absolute;top:0;inset-inline-end:0;height:2.5rem;width:2.5rem;z-index:50;transition:left .35s cubic-bezier(.22,.8,.3,1),width .35s cubic-bezier(.22,.8,.3,1),box-shadow .3s ease}
  .ss-btn{flex:0 0 2.5rem;width:2.5rem;padding:0;border-radius:9999px}
  .ss-input{width:0;padding:0;opacity:0;transition:opacity .2s ease}
  .ss.is-open .ss-form{box-shadow:0 8px 24px -8px rgb(0 0 0 / .5)}
  .ss.is-open .ss-input{padding:0 .5rem 0 1rem;opacity:1;transition-delay:.12s}
  .ss.is-open>div{position:fixed;inset-inline:1rem;top:4.25rem;margin-top:0}
  header:has(.ss.is-open) .hdr-rest{opacity:0;pointer-events:none}
  .hdr-rest{transition:opacity .2s ease}
}
@media (prefers-reduced-motion:reduce){.ss-form,.ss-input{transition:none}}
</style>
