@extends('themes.summit.layouts.app')
@section('title', $course->title)
@php
    $user = $auth_user;
    $item = \App\Models\LearningItem::where('type', 'course')->where('source_id', $course->id)->first();
    $record = $item ? \App\Models\LearningRecord::where('user_id', $user->id)->where('learning_item_id', $item->id)->first() : null;
    $pending = ! $isEnrolled && $user->isEnrollPending($course->id);
    $done = $record?->status === 'completed';
    $lines = fn ($text) => array_filter(array_map('trim', explode("\n", (string) $text)));
    $icons = ['lecture' => 'play-circle', 'quiz' => 'question-circle', 'assignment' => 'tasks'];
@endphp
@section('content')
<div class="container-page pc">
    <div class="pc-band" aria-hidden="true"></div>
    <section class="pc-hero text-white">
        <div class="space-y-3">
            <x-ui.breadcrumb class="!text-white/80 [&_a]:!text-white" :items="array_filter([__('ui.nav.browse') => route('courses'), $course->category?->category_name => ($course->category ? route('category_view', $course->category->slug) : null)], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH)" />
            <div class="flex flex-wrap items-center gap-2">
                @if($item?->mandatory)<x-ui.badge variant="mandatory">{{ __('ui.catalogue.mandatory') }}</x-ui.badge>@endif
                <x-ui.badge variant="neutral">{{ __('ui.levels.'.(int) $course->level) }}</x-ui.badge>
            </div>
            <h1 class="text-3xl font-bold">{{ $course->title }}</h1>
            @if($course->short_description)<p class="text-lg text-white/85">{{ $course->short_description }}</p>@endif
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-white/80">
                @if($course->rating_count)<span><x-ui.rating :value="$course->rating_value" :count="$course->rating_count" class="!text-white" /></span>@endif
                <span>{{ __('ui.catalogue.by', ['name' => $course->author->name]) }}</span>
                <span>{{ __('ui.course.sections', ['count' => $course->sections->count()]) }} · {{ __('ui.catalogue.lectures', ['count' => $course->total_lectures]) }}</span>
                @if($course->last_updated_at)<span>{{ __('ui.course.updated', ['date' => $course->last_updated_at->translatedFormat('F Y')]) }}</span>@endif
            </p>
        </div>
    </section>

        <aside class="pc-aside overflow-hidden rounded-md bg-surface text-ink shadow-popover">
            <img src="{{ media_image_uri($course->media)->image_md }}" width="480" height="270" alt="" decoding="async" class="aspect-video w-full object-cover">
            <div class="space-y-3 p-4">
                @if($isEnrolled)
                    @if($record)
                        <x-ui.progress :value="$record->progress" :label="__('ui.course.progress')" />
                    @endif
                    @if($done)
                        <x-ui.alert type="success">{{ __('ui.course.completed') }}</x-ui.alert>
                        <x-ui.button :href="route('certificate_download', $course->id)" block icon="certificate">{{ __('ui.course.download_certificate') }}</x-ui.button>
                    @else
                        <x-ui.button :href="$course->continue_url" block icon="play">{{ ($record?->progress ?? 0) > 0 ? __('ui.course.continue') : __('ui.course.start') }}</x-ui.button>
                        @if(($record?->progress ?? 0) >= 100)
                            <form method="POST" action="{{ route('course_complete', $course->id) }}">@csrf<x-ui.button type="submit" variant="outline" block icon="check">{{ __('ui.course.finish') }}</x-ui.button></form>
                        @endif
                    @endif
                @elseif($pending)
                    <x-ui.alert type="info">{{ __('ui.course.pending') }}</x-ui.alert>
                @else
                    <form method="POST" action="{{ route('course_enroll') }}">@csrf<input type="hidden" name="course_id" value="{{ $course->id }}">
                        <x-ui.button type="submit" block>{{ __('ui.course.enroll') }}</x-ui.button></form>
                @endif
                <x-ui.save-course :course="$course" :label="true" />
            </div>
        </aside>

    <div class="pc-main min-w-0" x-data="tabs(['overview', 'reviews', 'announcements', 'tools'].includes(location.hash.slice(1)) ? location.hash.slice(1) : (new URLSearchParams(location.search).has('stars') ? 'reviews' : 'overview'))">
        <div role="tablist" class="mb-6 flex flex-wrap gap-1 border-b border-line">
            @foreach(array_filter(['overview' => __('ui.player.overview'), 'reviews' => __('ui.course.reviews').' ('.(int) $course->rating_count.')', 'announcements' => ($isEnrolled || $extra['team']) ? __('ui.tools.announcements') : null, 'tools' => ($isEnrolled || $extra['team']) ? __('ui.tools.title') : null]) as $key => $label)
                <button type="button" role="tab" x-on:click="tab = '{{ $key }}'; history.replaceState(null, '', '#{{ $key }}')" :aria-selected="(tab === '{{ $key }}').toString()" :class="tab === '{{ $key }}' ? 'border-brand text-heading' : 'border-transparent text-muted hover:text-ink'" class="-mb-px cursor-pointer border-b-2 px-4 py-2.5 text-sm font-bold">{{ $label }}</button>
            @endforeach
        </div>
    <div class="space-y-10" x-show="tab === 'overview'" role="tabpanel">
        @if($lines($course->benefits))
            <section class="rounded-md border border-line bg-surface p-5">
                <h2 class="mb-3 text-xl font-bold text-heading">{{ __('ui.course.objectives') }}</h2>
                <ul class="grid gap-2 sm:grid-cols-2 text-sm">@foreach($lines($course->benefits) as $line)<li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 text-success-text" /><span>{{ $line }}</span></li>@endforeach</ul>
            </section>
        @endif

        <section>
            <h2 class="mb-3 text-xl font-bold text-heading">{{ __('ui.course.content') }}</h2>
            @foreach($course->sections as $section)
                <x-ui.accordion :title="$section->section_name" :meta="__('ui.catalogue.lectures', ['count' => $section->items->where('item_type', 'lecture')->count()])" :open="$loop->first">
                    <ul class="divide-y divide-line-2">
                        @foreach($section->items as $lesson)
                            <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                <span class="flex min-w-0 items-center gap-2">
                                    <x-ui.icon :name="$icons[$lesson->item_type] ?? 'file'" class="text-muted" />
                                    @if($isEnrolled || $lesson->is_preview)
                                        <a href="{{ route('single_'.$lesson->item_type, [$course->slug, $lesson->id]) }}" class="truncate text-link hover:underline">{{ $lesson->title }}</a>
                                    @else
                                        <span class="truncate">{{ $lesson->title }}</span>
                                    @endif
                                </span>
                                <span class="flex shrink-0 items-center gap-2">
                                    @if($lesson->is_preview && ! $isEnrolled)<x-ui.badge variant="info">{{ __('ui.course.preview') }}</x-ui.badge>@endif
                                    @if(! $isEnrolled && ! $lesson->is_preview)<x-ui.icon name="lock" class="text-muted" title="{{ __('ui.course.locked') }}" />@endif
                                    @if($lesson->is_completed)<x-ui.icon name="check-circle" class="text-success-text" />@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.accordion>
            @endforeach
        </section>

        @if($lines($course->requirements))
            <section><h2 class="mb-2 text-xl font-bold text-heading">{{ __('ui.course.requirements') }}</h2><ul class="list-disc space-y-1 ps-5 text-sm">@foreach($lines($course->requirements) as $line)<li>{{ $line }}</li>@endforeach</ul></section>
        @endif

        @if($course->description)
            <section><h2 class="mb-2 text-xl font-bold text-heading">{{ __('ui.course.description') }}</h2><div class="prose-lite text-sm leading-relaxed">{!! clean_html($course->description) !!}</div></section>
        @endif

        <section>
            <h2 class="mb-3 text-xl font-bold text-heading">{{ __('ui.course.instructors') }}</h2>
            <div class="flex flex-wrap gap-4">
                @foreach($course->instructors as $instructor)
                    <a href="{{ route('profile', $instructor->id) }}" class="flex items-center gap-3 rounded-md border border-line bg-surface p-3 hover:shadow-hover">
                        <x-ui.avatar :name="$instructor->name" size="lg" /><span><span class="block font-bold text-heading">{{ $instructor->name }}</span><span class="text-xs text-muted">{{ $instructor->job_title }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
    @include('themes.summit.partials.course-tabs')
    </div>
</div>
<style>
/* one grid: the dark band is only as tall as the title text; the image card hangs down from it beside the content */
.pc{display:grid;grid-template-columns:minmax(0,1fr);column-gap:2.5rem}
.pc-band{grid-area:1/1/2/-1;background:var(--sem-header);box-shadow:0 0 0 100vmax var(--sem-header);clip-path:inset(0 -100vmax)}
.pc-hero{grid-area:1/1;position:relative;padding-block:1.5rem}
.pc-aside{grid-area:2/1;position:relative;margin-top:1.5rem}
.pc-main{grid-area:3/1;padding-block:2rem}
.pc-aside img{aspect-ratio:16/9;width:100%;object-fit:cover}
@media (min-width:1024px){
 .pc{grid-template-columns:minmax(0,1fr) 28rem}
 .pc-hero{grid-area:1/1}
 .pc-aside{grid-area:1/2/3/2;align-self:start;position:sticky;top:5rem;z-index:2;margin-top:1.5rem}
 .pc-main{grid-area:2/1}
}
</style>
@endsection
