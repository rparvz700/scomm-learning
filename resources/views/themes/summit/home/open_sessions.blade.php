<section aria-labelledby="h-open-sessions" x-reveal>
    @include('themes.summit.home._heading', ['title' => __('ui.ann.home_title'), 'sub' => __('ui.ann.home_sub'), 'href' => route('sessions.open'), 'link' => __('ui.ann.see_all')])
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($d['items'] as $row)
            @include('themes.summit.sessions._announcement-card', $row)
        @endforeach
    </div>
</section>
