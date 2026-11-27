<section aria-labelledby="h-reviews" x-reveal>
    @include('themes.summit.home._heading', ['title' => __('ui.hm.reviews_title'), 'sub' => __('ui.hm.reviews_sub')])
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($d['items'] as $item)
            <figure class="flex flex-col rounded-lg border border-line bg-surface p-6 sm:p-7">
                <x-ui.rating :value="$item['rating']" />
                <blockquote class="mt-4 flex-1 text-lg leading-relaxed text-ink">“{{ $item['text'] }}”</blockquote>
                <figcaption class="mt-5 text-sm text-muted"><span class="font-bold text-heading">{{ $item['by'] }}</span> · <a href="{{ route('course', $item['course']->slug) }}" class="text-link hover:underline">{{ $item['course']->title }}</a></figcaption>
            </figure>
        @endforeach
    </div>
</section>
