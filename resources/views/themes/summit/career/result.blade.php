@extends('themes.summit.layouts.app')
@section('title', __('ui.career.result_title'))
@section('content')
<div class="container-page max-w-4xl space-y-6 py-8">
    <x-ui.breadcrumb :items="[__('ui.career.title') => route('career.index'), __('ui.career.result_title') => null]" />
    <div class="space-y-2">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.career.result_title') }}</h1>
        <p class="flex flex-wrap items-center gap-2 text-sm text-muted">{{ __('ui.career.you_chose') }}
            <x-ui.badge variant="info">{{ __('ui.career.dir_'.$goal->direction) }}</x-ui.badge>
            @foreach($areas as $a)<x-ui.badge>{{ $a->name() }}</x-ui.badge>@endforeach
            <a href="{{ route('career.step', 1) }}" class="font-bold text-link hover:underline">{{ __('ui.career.change_answers') }}</a></p>
    </div>

    @if($paths)
        <div class="space-y-4">
            @foreach($paths as $i => $p)
                @php($path = $p['path'])
                <x-ui.card :padding="false" class="overflow-hidden {{ $i === 0 ? 'ring-2 ring-brand' : '' }}">
                    <div class="space-y-3 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($i === 0)<x-ui.badge variant="success" icon="star">{{ __('ui.career.best_match') }}</x-ui.badge>@endif
                            <x-ui.badge :variant="['strong' => 'success', 'good' => 'info', 'partial' => 'neutral'][$p['label']]">{{ __('ui.career.match_'.$p['label']) }}</x-ui.badge>
                            @if($p['record'])<x-ui.badge variant="warning">{{ __('ui.career.already_started') }}</x-ui.badge>@endif
                        </div>
                        <h2 class="text-2xl font-bold text-heading"><a href="{{ route('paths.show', $path->id) }}" class="link-grow">{{ $path->title }}</a></h2>
                        @if($path->description)<p class="text-sm text-muted">{{ $path->description }}</p>@endif
                        <div class="rounded-md bg-surface-2 p-3 text-sm">
                            <p class="font-bold text-heading">{{ __('ui.career.why') }}</p>
                            <ul class="mt-1 list-disc space-y-0.5 ps-5 text-ink">@foreach($p['reasons'] as $r)<li>{{ __('ui.career.reason_'.$r['key'], $r['params']) }}</li>@endforeach</ul>
                        </div>
                        <dl class="grid gap-3 text-sm sm:grid-cols-3">
                            <div><dt class="font-bold text-ink">{{ __('ui.career.you_gain') }}</dt><dd class="text-muted">{{ $p['gains'] ? implode(', ', $p['gains']) : '—' }}</dd></div>
                            <div><dt class="font-bold text-ink">{{ __('ui.career.courses_n') }}</dt><dd class="text-muted">{{ $p['courses'] }}</dd></div>
                            <div><dt class="font-bold text-ink">{{ __('ui.career.time') }}</dt><dd class="text-muted">@if($p['weeks']){{ __('ui.career.weeks_at', ['weeks' => $p['weeks'], 'hours' => $p['hours']]) }}@elseif($p['hours']){{ __('ui.career.hours_n', ['hours' => $p['hours']]) }}@else—@endif</dd></div>
                        </dl>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-t border-line bg-surface-2 p-4 sm:px-6">
                        <form method="post" action="{{ route('career.choose', $path->id) }}">@csrf<x-ui.button type="submit" icon="play">{{ $p['record'] ? __('ui.career.continue_path') : __('ui.career.join') }}</x-ui.button></form>
                        <x-ui.button :href="route('paths.show', $path->id)" variant="outline">{{ __('ui.career.see_courses') }}</x-ui.button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @else
        <x-ui.card class="space-y-2"><h2 class="text-xl font-bold text-heading"><x-ui.icon name="info-circle" /> {{ __('ui.career.no_path') }}</h2><p class="text-sm text-muted">{{ __('ui.career.no_path_hint') }}</p></x-ui.card>
    @endif

    @if($courses->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-xl font-bold text-heading">{{ $paths ? __('ui.career.topic_courses') : __('ui.career.instead_courses') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($courses as $course)<x-ui.course-card :course="$course" :level="3" />@endforeach</div>
        </section>
    @endif

    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
        <form method="post" action="{{ route('career.save') }}">@csrf<x-ui.button type="submit" variant="outline" icon="save">{{ __('ui.career.save_goal') }}</x-ui.button></form>
        <x-ui.button :href="route('enrolled_courses')" variant="ghost">{{ __('ui.career.decide_later') }}</x-ui.button>
        <p class="basis-full text-xs text-muted">{{ __('ui.career.guidance') }}</p>
    </div>
</div>
@endsection
