@extends('themes.summit.layouts.app')
@section('title', $lecture->title)
@php
    $user = $auth_user;
    $flat = $course->sections->flatMap(fn ($s) => $s->items)->values();
    $index = $flat->search(fn ($i) => $i->id === $lecture->id);
    $prev = $index > 0 ? $flat[$index - 1] : null;
    $next = $flat[$index + 1] ?? null;
    $completed = (bool) $lecture->is_completed;
    $icons = ['lecture' => 'play-circle', 'quiz' => 'question-circle', 'assignment' => 'tasks'];

    // Player configuration (video.js options) per video source
    $source = $lecture->video_info('source');
    $video = null;
    $media = null;
    if ($isOpen && $source === 'youtube') {
        $video = ['techOrder' => ['youtube'], 'sources' => [['type' => 'video/youtube', 'src' => $lecture->video_info('source_youtube')]]];
    } elseif ($isOpen && $source === 'vimeo') {
        $video = ['techOrder' => ['vimeo'], 'sources' => [['type' => 'video/vimeo', 'src' => $lecture->video_info('source_vimeo')]]];
    } elseif ($isOpen && $source === 'external_url') {
        $video = ['sources' => [['type' => 'video/mp4', 'src' => $lecture->video_info('source_external_url')]]];
    } elseif ($isOpen && $source === 'html5' && ($media = \App\Models\Media::find($lecture->video_info('html5_video_id')))) {
        $video = ['sources' => [['type' => $media->mime_type, 'src' => media_file_uri($media)]]];
    }
    $captions = $video ? (array) $lecture->video_info('captions') : [];
    $position = $video ? (int) \App\Models\LectureProgress::where('user_id', $user->id)->where('content_id', $lecture->id)->value('position') : 0;
    $jump = request()->integer('t');   // a note or link can open the lesson at a time
    if ($jump > 0) {
        $position = $jump;
    }
    $bookmarked = \App\Models\LectureBookmark::where('user_id', $user->id)->where('content_id', $lecture->id)->exists();
    $notes = \App\Models\LectureNote::where('user_id', $user->id)->where('content_id', $lecture->id)->orderBy('position')->get(['id', 'position', 'body']);
    $questions = \App\Models\Discussion::with(['user', 'replies'])->where('content_id', $lecture->id)->where('discussion_id', 0)->latest('id')->limit(30)->get();
    $cfg = [
        'video' => $video,
        'position' => $position,
        'notes' => $notes,
        'token' => csrf_token(),
        'progressUrl' => route('player_progress', $lecture->id),
        'noteUrl' => route('player_note_store', $lecture->id),
        'bookmarkUrl' => route('player_bookmark', $lecture->id),
        'bookmarked' => $bookmarked,
        'noteDeleteUrl' => route('player_note_destroy', '__ID__'),
        'labels' => ['resume' => __('ui.player.resume', ['time' => ':time'])],
    ];
@endphp
@push('head')
    @if($video)<link rel="stylesheet" href="{{ asset('assets/plugins/video-js/video-js.min.css') }}">@endif
    @if($video)
    <style>
    /* the first play button: a round glass button in the middle of the video, with a soft pulse */
    .video-js .vjs-big-play-button{top:50%;left:50%;inset-inline-start:50%;margin:0;width:5rem;height:5rem;line-height:5rem;padding:0;border:3px solid #fff;border-radius:50%;transform:translate(-50%,-50%);background:color-mix(in srgb,var(--sem-primary) 88%,transparent);box-shadow:0 8px 28px rgb(0 0 0/.45);backdrop-filter:blur(6px);transition:transform .2s ease,box-shadow .2s ease,background-color .2s ease}
    .video-js .vjs-big-play-button .vjs-icon-placeholder{display:flex;align-items:center;justify-content:center;width:100%;height:100%}
    .video-js .vjs-big-play-button .vjs-icon-placeholder:before{position:static;width:auto;height:auto;font-size:2.4rem;line-height:1;margin-inline-start:.1em}   /* flex-centred; the small nudge makes the triangle look centred, not just its box */
    .video-js .vjs-big-play-button::after{content:"";position:absolute;inset:-3px;border-radius:50%;border:2px solid #fff;opacity:0;animation:vjs-ring 2s ease-out infinite;pointer-events:none}
    .video-js:hover .vjs-big-play-button,.video-js .vjs-big-play-button:focus{background:var(--sem-primary);transform:translate(-50%,-50%) scale(1.1);box-shadow:0 12px 34px rgb(0 0 0/.55)}
    .video-js .vjs-big-play-button:active{transform:translate(-50%,-50%) scale(.95)}
    .video-js.vjs-has-started .vjs-big-play-button{display:none}
    @keyframes vjs-ring{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.7);opacity:0}}
    @media (prefers-reduced-motion:reduce){.video-js .vjs-big-play-button::after{animation:none}.video-js .vjs-big-play-button{transition:none}}
    </style>
    @endif
@endpush
@push('scripts')
    @if($video)
        <script src="{{ asset('assets/plugins/video-js/video.min.js') }}"></script>
        @if($source === 'youtube')<script src="{{ asset('assets/plugins/video-js/Youtube.min.js') }}"></script>@endif
        @if($source === 'vimeo')<script src="{{ asset('assets/plugins/video-js/videojs-vimeo.min.js') }}"></script>@endif
    @endif
@endpush

@section('content')
<style>.lec-tabs::-webkit-scrollbar{display:none}@media (max-width:1023px){.lec-grid{grid-template-columns:minmax(0,1fr)}.lec-grid>*{min-width:0}}</style>
<div class="lec-grid container-page grid gap-6 py-4 lg:grid-cols-[1fr_21rem]" x-data="lecturePlayer(@js($cfg))">
    <div class="min-w-0 space-y-4">
        <nav class="text-sm"><a href="{{ route('course', $course->slug) }}" class="text-link"><x-ui.icon name="angle-left" class="rtl:rotate-180" /> {{ $course->title }}</a></nav>

        @if(! $isOpen)
            <x-ui.card><x-ui.empty-state icon="lock" :title="__('ui.player.locked')" :text="$lecture->drip->message">
                <x-ui.button :href="route('course', $course->slug)" size="sm">{{ __('ui.player.back_to_course') }}</x-ui.button></x-ui.empty-state></x-ui.card>
        @elseif($source === 'embedded')
            <div class="aspect-video overflow-hidden rounded-md bg-black [&_iframe]:size-full">{!! clean_html($lecture->video_info('source_embedded')) !!}</div>
        @elseif($video)
            <div class="overflow-hidden rounded-md bg-black">
                <video id="lecture_video" class="video-js vjs-fluid vjs-default-skin vjs-big-play-centered" controls preload="auto" playsinline>
                    @foreach($captions as $cap)
                        @if($capMedia = \App\Models\Media::find($cap['media_id'] ?? 0))<track kind="subtitles" src="{{ media_file_uri($capMedia) }}" srclang="{{ $cap['lang'] ?? 'en' }}" label="{{ $cap['label'] ?? strtoupper($cap['lang'] ?? 'en') }}">@endif
                    @endforeach
                </video>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-heading">{{ $lecture->title }} @if($isOpen)<span class="ms-1 align-middle" x-data="{ busy: false, msg: '', ok: true, t: null,
    say(m, ok) { this.msg = m; this.ok = ok; clearTimeout(this.t); this.t = setTimeout(() => this.msg = '', 3500); },
    async flip() {
        if (this.busy) return; this.busy = true;
        try {
            const r = await fetch(@js(route('player_bookmark', $lecture->id)), { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': @js(csrf_token()), Accept: 'application/json', 'Content-Type': 'application/json' }, body: '{}' });
            if (!r.ok) throw r.status;
            const d = await r.json(); bookmarked = !!d.bookmarked;
            this.say(bookmarked ? @js(__('ui.tools.bookmark_added')) : @js(__('ui.tools.bookmark_removed')), true);
        } catch (e) { this.say(@js(__('ui.tools.bookmark_failed')).replace(':status', typeof e === 'number' ? e : 'network'), false); }
        this.busy = false;
    } }">
    <button type="button" x-on:click="flip()" :disabled="busy" :aria-pressed="bookmarked.toString()" class="cursor-pointer text-xl" aria-label="{{ __('ui.tools.bookmark') }}"><svg viewBox="0 0 24 24" width="1.25em" height="1.25em" aria-hidden="true" style="display:block;transition:transform .2s ease" :style="bookmarked ? 'transform:scale(1.12);color:#e5a100' : 'color:inherit;opacity:.6'"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" :fill="bookmarked ? 'currentColor' : 'none'"/></svg></button>
    <span role="status" aria-live="polite" x-show="msg" x-cloak x-transition.opacity class="rounded-md px-4 py-2.5 text-sm font-bold text-white shadow-lg" :style="'position:fixed;bottom:1.25rem;left:50%;transform:translateX(-50%);z-index:60;max-width:90vw;background:' + (ok ? '#15803d' : '#b91c1c')" x-text="msg"></span>
</span>
            @endif</h1>
            <div class="flex items-center gap-2">
                @if($prev)<x-ui.button :href="route('single_'.$prev->item_type, [$course->slug, $prev->id])" variant="outline" size="sm" icon="angle-left">{{ __('ui.player.previous') }}</x-ui.button>@endif
                @if($isOpen && $isEnrolled)
                    @if($completed)
                        <x-ui.badge variant="success" icon="check">{{ __('ui.player.done') }}</x-ui.badge>
                        @if($next)<x-ui.button :href="route('single_'.$next->item_type, [$course->slug, $next->id])" size="sm">{{ __('ui.player.next') }}</x-ui.button>@endif
                    @else
                        <form method="POST" action="{{ route('content_complete', $lecture->id) }}">@csrf<x-ui.button type="submit" size="sm" icon="check">{{ __('ui.player.complete_next') }}</x-ui.button></form>
                    @endif
                @endif
            </div>
        </div>

        <div role="tablist" class="lec-tabs flex gap-1 border-b border-line" style="overflow-x:auto;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch;scrollbar-width:none">
            @foreach(array_filter(['overview' => __('ui.player.overview'), 'notes' => __('ui.player.notes'), 'qa' => __('ui.player.qa'), 'reviews' => __('ui.course.reviews'), 'announcements' => ($isEnrolled || $extra['team']) ? __('ui.tools.announcements') : null, 'tools' => ($isEnrolled || $extra['team']) ? __('ui.tools.title') : null]) as $key => $label)
                <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" :aria-selected="(tab === '{{ $key }}').toString()"
                    :class="tab === '{{ $key }}' ? 'border-brand text-heading' : 'border-transparent text-muted hover:text-ink'"
                    class="-mb-px shrink-0 cursor-pointer whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-bold">{{ $label }}</button>
            @endforeach
        </div>

        <section x-show="tab === 'overview'" role="tabpanel" class="space-y-4">
            @if($isOpen && $lecture->text)<div class="prose-lite text-sm leading-relaxed">{!! clean_html($lecture->text) !!}</div>@endif
            @if($isOpen && $lecture->attachments->isNotEmpty())
                <div><h2 class="mb-2 font-bold text-heading">{{ __('ui.player.resources') }}</h2>
                    <ul class="space-y-1 text-sm">@foreach($lecture->attachments as $att)<li><a class="text-link hover:underline" href="{{ route('attachment_download', $att->hash_id) }}"><x-ui.icon name="download" /> {{ $att->media?->title ?: $att->media?->name }}</a></li>@endforeach</ul></div>
            @endif
            <details class="text-xs text-muted"><summary class="cursor-pointer">{{ __('ui.player.shortcuts') }}</summary>
                <ul class="mt-1 space-y-0.5"><li>{{ __('ui.player.sc_play') }}</li><li>{{ __('ui.player.sc_seek') }}</li><li>{{ __('ui.player.sc_mute') }}</li><li>{{ __('ui.player.sc_full') }}</li><li>{{ __('ui.player.sc_speed') }}</li></ul></details>
        </section>

        <section x-show="tab === 'notes'" x-cloak role="tabpanel" class="space-y-4">
            <form x-on:submit.prevent="addNote" class="space-y-2">
                <label for="note-body" class="text-sm font-bold" x-text="@js(__('ui.player.add_note', ['time' => '__T__'])).replace('__T__', fmt(now))"></label>
                <x-ui.textarea id="note-body" rows="3" x-model="draft" maxlength="2000" :placeholder="__('ui.player.note_placeholder')" />
                <x-ui.button type="submit" size="sm">{{ __('ui.player.save_note') }}</x-ui.button>
            </form>
            <p x-show="notes.length === 0" class="text-sm text-muted">{{ __('ui.player.no_notes') }}</p>
            <ul class="space-y-2">
                <template x-for="note in notes" :key="note.id">
                    <li class="flex items-start gap-3 rounded-md border border-line bg-surface p-3 text-sm">
                        <button type="button" class="cursor-pointer font-mono text-link" x-on:click="seek(note.position)" x-text="fmt(note.position)"></button>
                        <span class="min-w-0 flex-1 break-words" x-text="note.body"></span>
                        <button type="button" class="cursor-pointer text-danger-text" x-on:click="removeNote(note)" aria-label="{{ __('ui.player.delete') }}"><i class="la la-trash" aria-hidden="true"></i></button>
                    </li>
                </template>
            </ul>
        </section>

        <section x-show="tab === 'qa'" x-cloak role="tabpanel" class="space-y-4">
            @if($isOpen && $isEnrolled)
                <form method="POST" action="{{ route('ask_question') }}" class="space-y-3 rounded-md border border-line bg-surface p-4">@csrf
                    <input type="hidden" name="content_id" value="{{ $lecture->id }}">
                    <x-ui.field name="title" :label="__('ui.player.question_title')"><x-ui.input name="title" maxlength="220" required /></x-ui.field>
                    <x-ui.field name="message" :label="__('ui.player.question_body')"><x-ui.textarea name="message" rows="3" required /></x-ui.field>
                    <x-ui.button type="submit" size="sm">{{ __('ui.player.post_question') }}</x-ui.button>
                </form>
            @endif
            @forelse($questions as $q)
                <article class="rounded-md border border-line bg-surface p-4 text-sm">
                    <header class="mb-1 flex items-center gap-2"><x-ui.avatar :name="$q->user->name" size="sm" /><strong>{{ $q->title }}</strong>@if($q->replied)<x-ui.badge variant="success">{{ __('ui.player.answered') }}</x-ui.badge>@endif</header>
                    <p class="text-xs text-muted">{{ $q->user->name }} · {{ $q->created_at?->diffForHumans() }}</p>
                    <div class="prose-lite mt-2">{!! clean_html($q->message) !!}</div>
                    @foreach($q->replies as $reply)
                        <div class="mt-3 border-s-2 border-line ps-3"><p class="text-xs text-muted">{{ $reply->user->name }} · {{ $reply->created_at?->diffForHumans() }}</p><div class="prose-lite">{!! clean_html($reply->message) !!}</div></div>
                    @endforeach
                </article>
            @empty
                <p class="text-sm text-muted">{{ __('ui.player.no_questions') }}</p>
            @endforelse
        </section>
        @include('themes.summit.partials.course-tabs')
    </div>

    <aside class="lg:sticky lg:top-20 lg:self-start" aria-label="{{ __('ui.player.content') }}">
        <h2 class="mb-2 font-bold text-heading">{{ __('ui.player.content') }}</h2>
        <div class="max-h-[calc(100vh-8rem)] overflow-y-auto">
            @foreach($course->sections as $section)
                <x-ui.accordion :title="$section->section_name" :open="$section->items->contains('id', $lecture->id)">
                    <ul class="-mx-4 -my-3 divide-y divide-line-2">
                        @foreach($section->items as $row)
                            @php($open = $isEnrolled || $row->is_preview)
                            <li class="{{ $row->id === $lecture->id ? 'bg-surface-2' : '' }}">
                                <a @if($open) href="{{ route('single_'.$row->item_type, [$course->slug, $row->id]) }}" @endif @if($row->id === $lecture->id) aria-current="page" @endif
                                   class="flex items-center gap-2 px-4 py-2.5 text-sm {{ $open ? 'hover:bg-surface-2' : 'cursor-not-allowed text-muted' }}">
                                    <x-ui.icon :name="$row->is_completed ? 'check-circle' : ($icons[$row->item_type] ?? 'file')" class="{{ $row->is_completed ? 'text-success-text' : 'text-muted' }}" />
                                    <span class="min-w-0 flex-1 truncate {{ $row->id === $lecture->id ? 'font-bold' : '' }}">{{ $row->title }}</span>
                                    @if(! $open)<x-ui.icon name="lock" />@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.accordion>
            @endforeach
        </div>
    </aside>
</div>
@endsection
