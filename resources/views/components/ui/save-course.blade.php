@props(['course', 'label' => false])
@auth
@php
    // one query per request, however many cards are on the page
    $ids = request()->attributes->get('wishlist_ids');
    if ($ids === null) {
        $ids = auth()->user()->wishlist()->pluck('courses.id')->all();
        request()->attributes->set('wishlist_ids', $ids);
    }
    $isSaved = in_array($course->id, $ids, true);
@endphp
<button type="button"
    x-data="{ saved: @js($isSaved), busy: false,
        async toggle() {
            if (this.busy) return; this.busy = true; const was = this.saved; this.saved = !was;
            try {
                const r = await fetch(@js(route('update_wish_list')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ course_id: {{ (int) $course->id }} }) });
                if (!r.ok) throw new Error(); const d = await r.json(); this.saved = d.state === 'added';
            } catch (e) { this.saved = was; } finally { this.busy = false; }
        } }"
    x-on:click.prevent.stop="toggle()" :aria-pressed="saved.toString()" aria-label="{{ __('ui.course.save') }}: {{ $course->title }}" title="{{ __('ui.course.save') }}"
    {{ $attributes->merge(['class' => 'save-course']) }}
    @if(! $label) style="position:absolute;top:.5rem;inset-inline-end:.5rem;z-index:5;width:2.25rem;height:2.25rem;border-radius:50%;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1.2rem;background:rgb(255 255 255/.92);box-shadow:0 2px 8px rgb(0 0 0/.25);transition:transform .15s" onmouseover="this.style.transform='scale(1.12)'" onmouseout="this.style.transform=''"
    @else style="display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.6rem 1rem;border-radius:6px;border:1px solid var(--line);background:transparent;color:inherit;font-weight:700;cursor:pointer" @endif>
    <i class="la" :class="saved ? 'la-heart' : 'la-heart-o'" :style="saved ? 'color:#e0245e' : (@js(! $label) ? 'color:#444' : '')" aria-hidden="true"></i>
    @if($label)<span x-text="saved ? @js(__('ui.course.saved')) : @js(__('ui.course.save'))"></span>@endif
</button>
@endauth
