@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-muted">{{ __('ui.common.showing', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
        <ul class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <li class="rounded-sm border border-line px-3 py-1.5 text-muted opacity-50" aria-disabled="true">{{ __('ui.common.previous') }}</li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="block rounded-sm border border-line px-3 py-1.5 text-outline hover:bg-outline-hover">{{ __('ui.common.previous') }}</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-muted">{{ $element }}</li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page" class="rounded-sm border border-brand bg-brand px-3 py-1.5 font-bold text-on-brand">{{ $page }}</li>
                        @else
                            <li><a href="{{ $url }}" class="block rounded-sm border border-line px-3 py-1.5 text-outline hover:bg-outline-hover" aria-label="{{ __('ui.common.page', ['page' => $page]) }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="block rounded-sm border border-line px-3 py-1.5 text-outline hover:bg-outline-hover">{{ __('ui.common.next') }}</a></li>
            @else
                <li class="rounded-sm border border-line px-3 py-1.5 text-muted opacity-50" aria-disabled="true">{{ __('ui.common.next') }}</li>
            @endif
        </ul>
    </nav>
@endif
