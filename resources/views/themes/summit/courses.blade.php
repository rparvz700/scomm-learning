@extends('themes.summit.layouts.app')
@php
    $heading = request()->path() === 'courses' ? __('ui.catalogue.title') : $title;
@endphp
@section('title', $heading)
@section('content')
@php
    $has = request()->hasAny(['q', 'category', 'topic', 'level', 'rating', 'video_duration', 'mandatory']);
    $durations = ['0_2', '3_5', '6_10', '11_20', '21'];
@endphp
<div class="container-page py-6" x-data="{ filters: false, view: (() => { try { return localStorage.getItem('courseView') === 'grid' ? 'grid' : 'flow'; } catch (e) { return 'flow'; } })(), setView(v) { this.view = v; try { localStorage.setItem('courseView', v); } catch (e) {} } }">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-heading">{{ $heading }}</h1>
            <p class="text-sm text-muted">{{ trans_choice('ui.catalogue.results', $courses->total(), ['count' => $courses->total()]) }}</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex overflow-hidden rounded-sm border border-line bg-surface" role="group" aria-label="{{ __('ui.catalogue.view_label') }}">
                <button type="button" class="cursor-pointer px-3 py-2 text-sm" :class="view === 'grid' ? 'bg-brand text-white' : 'text-ink hover:bg-surface-2'" :aria-pressed="(view === 'grid').toString()" x-on:click="setView('grid')" title="{{ __('ui.catalogue.view_grid') }}" aria-label="{{ __('ui.catalogue.view_grid') }}"><x-ui.icon name="th-large" /></button>
                <button type="button" class="cursor-pointer border-s border-line px-3 py-2 text-sm" :class="view === 'flow' ? 'bg-brand text-white' : 'text-ink hover:bg-surface-2'" :aria-pressed="(view === 'flow').toString()" x-on:click="setView('flow')" title="{{ __('ui.catalogue.view_flow') }}" aria-label="{{ __('ui.catalogue.view_flow') }}"><x-ui.icon name="images" /></button>
            </div>
            <button type="button" class="btn-lite cursor-pointer rounded-sm border border-line bg-surface px-3 py-2 text-sm lg:hidden" x-on:click="filters = !filters"><x-ui.icon name="sliders-h" /> {{ __('ui.catalogue.filters') }}</button>
            <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                @foreach(request()->except(['sort', 'page']) as $k => $v)
                    @if(is_array($v))@foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach @else<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                @endforeach
                <label for="sort" class="sr-only">{{ __('ui.catalogue.sort') }}</label>
                <x-ui.select name="sort" onchange="this.form.submit()" class="w-auto">
                    <option value="">{{ __('ui.catalogue.newest') }}</option>
                    <option value="most-reviewed" @selected(request('sort') === 'most-reviewed')>{{ __('ui.catalogue.most_reviewed') }}</option>
                    <option value="highest-rated" @selected(request('sort') === 'highest-rated')>{{ __('ui.catalogue.highest_rated') }}</option>
                </x-ui.select>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
        <aside class="lg:block" :class="filters ? 'block' : 'hidden'" aria-label="{{ __('ui.catalogue.filters') }}">
            <form method="GET" action="{{ url()->current() }}" class="space-y-5 rounded-md border border-line bg-surface p-4">
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <x-ui.field name="q" :label="__('ui.search.label')"><x-ui.input type="search" name="q" :value="request('q')" /></x-ui.field>

                <x-ui.field name="category" :label="__('ui.catalogue.topic')">
                    <x-ui.select name="category">
                        <option value="">{{ __('ui.catalogue.all_topics') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->category_name }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <fieldset class="flex flex-col gap-2"><legend class="text-sm font-bold text-ink">{{ __('ui.catalogue.level') }}</legend>
                    @foreach([1, 2, 3, 4] as $level)
                        <x-ui.checkbox name="level[]" :value="$level" :label="__('ui.levels.'.$level)" :checked="in_array($level, (array) request('level'))" />
                    @endforeach
                </fieldset>

                <x-ui.field name="rating" :label="__('ui.catalogue.rating')">
                    <x-ui.select name="rating">
                        <option value="">—</option>
                        @foreach([4.5, 4, 3.5, 3] as $r)<option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ __('ui.catalogue.rating_up', ['n' => $r]) }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field name="video_duration" :label="__('ui.catalogue.duration')">
                    <x-ui.select name="video_duration">
                        <option value="">—</option>
                        @foreach($durations as $d)<option value="{{ $d }}" @selected(request('video_duration') === $d)>{{ __('ui.catalogue.dur_'.$d) }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.checkbox name="mandatory" value="1" :label="__('ui.catalogue.mandatory_only')" :checked="request()->boolean('mandatory')" />

                <div class="flex gap-2">
                    <x-ui.button type="submit" size="sm">{{ __('ui.catalogue.apply') }}</x-ui.button>
                    @if($has)<x-ui.button :href="url()->current()" variant="ghost" size="sm">{{ __('ui.catalogue.clear') }}</x-ui.button>@endif
                </div>
            </form>
        </aside>

        <section>
            @if($courses->isEmpty())
                <x-ui.card><x-ui.empty-state icon="search" :title="__('ui.catalogue.no_results')"><x-ui.button :href="url()->current()" variant="outline" size="sm">{{ __('ui.catalogue.clear') }}</x-ui.button></x-ui.empty-state></x-ui.card>
            @else
                <div x-show="view === 'flow'" style="display:none">
                    @include('themes.summit.partials.course-flow', ['courses' => $flowCourses, 'mandatoryIds' => $mandatory_ids])
                </div>
                <div x-show="view === 'grid'" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($courses as $course)
                        <x-ui.course-card :course="$course" :mandatory="in_array($course->id, $mandatory_ids)" />
                    @endforeach
                </div>
                <div class="mt-6" x-show="view === 'grid'">{{ $courses->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
