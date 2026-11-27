<section aria-labelledby="h-sessions" x-reveal="120" class="h-full">
    @include('themes.summit.home._heading', ['title' => __('ui.hm.sessions_title'), 'sub' => __('ui.hm.sessions_sub'), 'href' => route('sessions.calendar'), 'link' => __('ui.hm.calendar')])
    <ul class="space-y-3">
        @foreach($d['items'] as $item)
            <li>
                @if($item['link'])
                    <a href="{{ route('sessions.show', $item['session']->id) }}" class="motion-lift flex items-center gap-5 rounded-lg border border-line bg-surface p-4 hover:bg-surface-alt sm:p-5">@include('themes.summit.home._session-inner', ['item' => $item])</a>
                @else
                    <div class="flex items-center gap-5 rounded-lg border border-line bg-surface p-4 sm:p-5">@include('themes.summit.home._session-inner', ['item' => $item])</div>
                @endif
            </li>
        @endforeach
    </ul>
</section>
