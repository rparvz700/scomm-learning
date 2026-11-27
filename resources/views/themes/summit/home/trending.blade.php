<section aria-labelledby="h-trending" x-reveal>
    @include('themes.summit.home._heading', ['title' => __('ui.hm.trending_title'), 'sub' => __('ui.hm.trending_sub'), 'href' => route('courses'), 'link' => __('ui.hm.browse_all')])
    <div class="-mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
        @foreach($d['courses'] as $course)
            <div class="w-72 shrink-0 snap-start"><x-ui.course-card :level="3" :course="$course" :mandatory="in_array($course->id, $d['mandatory'])" class="h-full" /></div>
        @endforeach
    </div>
</section>
