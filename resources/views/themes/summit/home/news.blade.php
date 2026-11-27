<section aria-labelledby="h-news" x-reveal>
    @include('themes.summit.home._heading', ['title' => __('ui.hm.news_title'), 'sub' => __('ui.hm.news_sub')])
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($d['posts'] as $row)
            <article class="motion-lift group flex flex-col rounded-lg border border-line bg-surface p-6 sm:p-7">
                <p class="text-sm text-muted">{{ $row['post']->created_at?->translatedFormat('j F Y') }}</p>
                <h3 class="mt-2 text-xl font-bold leading-snug text-heading"><a href="{{ $row['post']->url }}" class="link-grow">{{ $row['post']->title }}</a></h3>
                <p class="mt-2 flex-1 text-base text-muted">{{ $row['excerpt'] }}</p>
                <a href="{{ $row['post']->url }}" class="mt-4 text-sm font-bold text-link hover:underline">{{ __('ui.hm.read') }} <x-ui.icon name="angle-right" class="rtl:rotate-180" /></a>
            </article>
        @endforeach
    </div>
</section>
