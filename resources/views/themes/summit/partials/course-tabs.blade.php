@php
    $x = $extra;
    $stats = $course->rating_stats ?? null;
    $total = (int) $course->rating_count;
    $dist = [5 => $course->five_star_count, 4 => $course->four_star_count, 3 => $course->three_star_count, 2 => $course->two_star_count, 1 => $course->one_star_count];
    $days = [1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat', 7 => 'sun'];
@endphp

{{-- ------------------------------------------------------------ reviews --}}
<section x-show="tab === 'reviews'" x-cloak role="tabpanel" id="reviews" class="space-y-6">
    <div class="grid gap-6 sm:grid-cols-[12rem_1fr]">
        <div class="text-center"><p class="text-5xl font-bold text-heading">{{ number_format((float) $course->rating_value, 1) }}</p><x-ui.rating :value="$course->rating_value" /><p class="text-xs text-muted">{{ trans_choice('ui.tools.n_ratings', $total, ['count' => $total]) }}</p></div>
        <ul class="space-y-1.5" aria-label="{{ __('ui.tools.distribution') }}">
            @foreach($dist as $star => $n)
                <li><a href="{{ request()->fullUrlWithQuery(['stars' => $x['stars'] === $star ? null : $star]) }}#reviews" class="flex items-center gap-2 text-sm hover:underline" @if($x['stars'] === $star) aria-current="true" @endif>
                    <span class="w-14">{{ __('ui.tools.n_stars', ['n' => $star]) }}</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-progress-track"><span class="block h-full bg-progress" style="width: {{ $total ? (int) round($n * 100 / $total) : 0 }}%"></span></span>
                    <span class="w-10 text-end text-muted">{{ $total ? (int) round($n * 100 / $total) : 0 }}%</span></a></li>
            @endforeach
        </ul>
    </div>

    @if($isEnrolled || $x['team'])
        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ $x['myReview'] ? __('ui.tools.edit_review') : __('ui.tools.write_review') }}</h2>
            <form method="POST" action="{{ route('save_review', $course->id) }}" class="space-y-3" x-data="{ rating: {{ (int) ($x['myReview']->rating ?? 0) }}, hover: 0 }">@csrf
                <fieldset><legend class="sr-only">{{ __('ui.catalogue.rating') }}</legend>
                    <div class="flex gap-1" x-on:mouseleave="hover = 0">
                        @foreach([1, 2, 3, 4, 5] as $s)
                            <label class="cursor-pointer text-3xl" x-on:mouseenter="hover = {{ $s }}"><input type="radio" name="rating_value" value="{{ $s }}" class="sr-only" required x-model.number="rating" @checked((int) ($x['myReview']->rating ?? 0) === $s)>
                                <span :class="(hover || rating) >= {{ $s }} ? 'text-warning-text' : 'text-line'" aria-hidden="true">★</span><span class="sr-only">{{ __('ui.tools.n_stars', ['n' => $s]) }}</span></label>
                        @endforeach
                    </div></fieldset>
                <x-ui.field name="review" :label="__('ui.tools.review_text')"><x-ui.textarea name="review" rows="4">{{ old('review', strip_tags((string) ($x['myReview']->review ?? ''))) }}</x-ui.textarea></x-ui.field>
                <div class="flex gap-2"><x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button></div>
            </form>
            @if($x['myReview'])<form method="POST" action="{{ route('review_delete', $x['myReview']->id) }}" onsubmit="return confirm('{{ __('ui.outline.confirm_delete') }}')">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">{{ __('ui.tools.delete_review') }}</x-ui.button></form>@endif
        </x-ui.card>
    @endif

    <div class="space-y-4">
        @forelse($x['reviews'] as $review)
            <article class="space-y-2 border-t border-line pt-4">
                <header class="flex items-center gap-3"><x-ui.avatar :name="$x['people'][$review->user_id] ?? '?'" size="sm" /><div><p class="text-sm font-bold">{{ $x['people'][$review->user_id] ?? '?' }}</p><p class="flex items-center gap-2 text-xs text-muted"><x-ui.rating :value="$review->rating" /> {{ $review->created_at?->diffForHumans() }}</p></div></header>
                @if($review->review)<div class="prose-lite text-sm">{!! nl2br(clean_html($review->review)) !!}</div>@endif
                @if($reply = $x['replies']->get($review->id))
                    <div class="ms-6 rounded-md bg-surface-2 p-3 text-sm"><p class="mb-1 font-bold">{{ __('ui.tools.instructor_reply', ['name' => $x['people'][$reply->user_id] ?? '']) }}</p><div class="prose-lite">{!! clean_html($reply->review) !!}</div></div>
                @elseif($x['team'])
                    <form method="POST" action="{{ route('review_reply', $review->id) }}" class="ms-6 flex gap-2">@csrf<x-ui.input name="reply" :placeholder="__('ui.tools.reply_placeholder')" maxlength="2000" required /><x-ui.button type="submit" size="sm" variant="outline">{{ __('ui.inst.reply') }}</x-ui.button></form>
                @endif
            </article>
        @empty
            <p class="text-sm text-muted">{{ __('ui.tools.no_reviews') }}</p>
        @endforelse
    </div>
</section>

@if($isEnrolled || $x['team'])
{{-- ------------------------------------------------------ announcements --}}
<section x-show="tab === 'announcements'" x-cloak role="tabpanel" id="announcements" class="space-y-4">
    @if($x['team'])
        <x-ui.card class="space-y-3"><h2 class="text-lg font-bold text-heading">{{ __('ui.tools.new_announcement') }}</h2>
            <form method="POST" action="{{ route('announce', $course->id) }}" class="space-y-3">@csrf
                <x-ui.field name="title" :label="__('ui.tools.ann_title')" required><x-ui.input name="title" maxlength="190" required /></x-ui.field>
                <x-ui.field name="body" :label="__('ui.tools.ann_body')" required><x-ui.textarea name="body" rows="4" required /></x-ui.field>
                <x-ui.button type="submit" size="sm">{{ __('ui.tools.publish_announcement') }}</x-ui.button></form></x-ui.card>
    @endif
    @forelse($x['announcements'] as $a)
        <x-ui.card class="space-y-1"><div class="flex items-start justify-between gap-2"><h3 class="font-bold text-heading">{{ $a->title }}</h3>
            @if($x['team'])<form method="POST" action="{{ route('announcement_delete', $a->id) }}">@csrf @method('DELETE')<button class="cursor-pointer text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form>@endif</div>
            <p class="text-xs text-muted">{{ $a->created_at?->translatedFormat('j F Y') }}</p><div class="prose-lite text-sm">{!! clean_html($a->body) !!}</div></x-ui.card>
    @empty
        <p class="text-sm text-muted">{{ __('ui.tools.no_announcements') }}</p>
    @endforelse
</section>

{{-- ------------------------------------------------------ learning tools --}}
<section x-show="tab === 'tools'" x-cloak role="tabpanel" id="tools" class="space-y-6">
    <x-ui.card class="space-y-3">
        <h2 class="text-lg font-bold text-heading"><x-ui.icon name="bell" /> {{ __('ui.tools.reminder') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.tools.reminder_hint') }}</p>
        <form method="POST" action="{{ route('reminder_save', $course->id) }}" class="space-y-3">@csrf
            <fieldset class="flex flex-wrap gap-2"><legend class="sr-only">{{ __('ui.tools.days') }}</legend>
                @foreach($days as $n => $key)<label class="cursor-pointer"><input type="checkbox" name="days[]" value="{{ $n }}" class="peer sr-only" @checked(in_array($n, (array) ($x['reminder']->days ?? [1, 3, 5])))>
                    <span class="inline-block rounded-sm border border-line px-3 py-1.5 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-on-brand peer-focus-visible:outline">{{ __('ui.tools.day_'.$key) }}</span></label>@endforeach
            </fieldset>
            <x-ui.field name="at" :label="__('ui.tools.at')" class="max-w-40"><x-ui.input name="at" type="time" :value="$x['reminder']->at ?? '09:00'" required /></x-ui.field>
            <div class="flex gap-2"><x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button></div>
        </form>
        @if($x['reminder'])<form method="POST" action="{{ route('reminder_delete', $course->id) }}">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">{{ __('ui.tools.reminder_off') }}</x-ui.button></form>@endif
    </x-ui.card>

    @php
        $here = isset($lecture) ? $lecture->id : null;   // on a lesson page the current lesson's bookmark and notes are live (they change without a reload)
        $otherBookmarks = collect($x['bookmarks'])->reject(fn ($b) => $b['id'] === $here);
        $otherNotes = collect($x['notes'])->reject(fn ($rows, $id) => (int) $id === $here);
    @endphp
    <x-ui.card class="space-y-2"><h2 class="text-lg font-bold text-heading"><x-ui.icon name="bookmark" /> {{ __('ui.tools.bookmarks') }}</h2>
        <ul class="text-sm">
            @if($here)<li x-show="bookmarked" x-cloak><a class="text-link hover:underline" href="{{ route('single_lecture', [$course->slug, $here]) }}">{{ $lecture->title }}</a></li>@endif
            @foreach($otherBookmarks as $b)<li><a class="text-link hover:underline" href="{{ route('single_lecture', [$course->slug, $b['id']]) }}">{{ $b['title'] }}</a></li>@endforeach
            @if($here)<li class="text-muted" x-show="! bookmarked && {{ $otherBookmarks->isEmpty() ? 'true' : 'false' }}" x-cloak>{{ __('ui.tools.no_bookmarks') }}</li>
            @elseif($otherBookmarks->isEmpty())<li class="text-muted">{{ __('ui.tools.no_bookmarks') }}</li>@endif
        </ul></x-ui.card>

    <x-ui.card class="space-y-2"><h2 class="text-lg font-bold text-heading"><x-ui.icon name="sticky-note" /> {{ __('ui.tools.my_notes') }}</h2>
        @if($here)
            <div x-show="notes.length" x-cloak><p class="font-bold">{{ $lecture->title }}</p>
                <ul class="text-sm"><template x-for="n in notes" :key="n.id"><li><button type="button" class="cursor-pointer font-mono text-link hover:underline" x-on:click="seek(n.position)" x-text="fmt(n.position)"></button> <span x-text="n.body"></span></li></template></ul></div>
        @endif
        @foreach($otherNotes as $lessonId => $rows)
            <div><p class="font-bold">{{ $x['lessonTitles'][$lessonId] ?? '' }}</p>
                <ul class="text-sm">@foreach($rows as $n)<li><a class="font-mono text-link hover:underline" href="{{ route('single_lecture', [$course->slug, $lessonId]) }}?t={{ $n->position }}">{{ gmdate($n->position >= 3600 ? 'G:i:s' : 'i:s', $n->position) }}</a> {{ $n->body }}</li>@endforeach</ul></div>
        @endforeach
        @if($here)<p class="text-sm text-muted" x-show="notes.length === 0 && {{ $otherNotes->isEmpty() ? 'true' : 'false' }}" x-cloak>{{ __('ui.tools.no_notes') }}</p>
        @elseif($otherNotes->isEmpty())<p class="text-sm text-muted">{{ __('ui.tools.no_notes') }}</p>@endif</x-ui.card>
</section>
@endif
