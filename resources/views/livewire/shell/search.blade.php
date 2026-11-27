<div class="relative mx-auto w-full max-w-2xl" x-data="{ focus: false }" x-on:click.outside="focus = false" x-on:keydown.escape="focus = false">
    <form wire:submit="submit" role="search" class="flex overflow-hidden rounded-full bg-surface text-ink">
        <label for="shell-search" class="sr-only">{{ __('ui.search.label') }}</label>
        <input id="shell-search" type="search" wire:model.live.debounce.250ms="query" x-on:focus="focus = true" autocomplete="off"
               placeholder="{{ __('ui.search.placeholder') }}"
               class="min-w-0 flex-1 bg-transparent px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:shadow-none">
        <button type="submit" class="cursor-pointer bg-blue-500 px-4 text-lg text-navy-900 hover:bg-blue-300" aria-label="{{ __('ui.search.label') }}"><i class="la la-search" aria-hidden="true"></i></button>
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
