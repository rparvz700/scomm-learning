@extends('themes.summit.layouts.app')
@section('title', $course->title)
@section('content')
<div class="container-page space-y-6 py-6">
    @include('themes.summit.dashboard.courses._nav')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-3xl font-bold text-heading">{{ $course->title }}</h1>
            <x-ui.badge :variant="['0' => 'neutral', '1' => 'success', '2' => 'warning'][(string) $course->status] ?? 'neutral'">{{ __('ui.studio.status_'.(int) $course->status) }}</x-ui.badge></div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('studio.outline', $course->id)" size="sm" icon="list">{{ __('ui.outline.title') }}</x-ui.button>
            <x-ui.button :href="route('edit_course_curriculum', $course->id)" variant="outline" size="sm" icon="edit">{{ __('ui.studio.edit_content') }}</x-ui.button>
            <x-ui.button :href="route('publish_course', $course->id)" variant="outline" size="sm" icon="paper-plane">{{ __('ui.studio.publish') }}</x-ui.button>
            <x-ui.button :href="route('studio.export', $course->id)" variant="outline" size="sm" icon="download">{{ __('ui.studio.export') }}</x-ui.button>
            <x-ui.button :href="route('studio.export', [$course->id, 'format' => 'json'])" variant="ghost" size="sm">{{ __('ui.studio.export_json') }}</x-ui.button>
            <x-ui.button :href="route('studio.import').'#update'" variant="ghost" size="sm" icon="sync">{{ __('ui.studio.update_title') }}</x-ui.button>
            <form method="POST" action="{{ route('studio.duplicate', $course->id) }}">@csrf<x-ui.button type="submit" variant="outline" size="sm" icon="copy">{{ __('ui.studio.duplicate') }}</x-ui.button></form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.readiness') }}</h2>
            @if(empty($findings))
                <x-ui.alert type="success">{{ __('ui.studio.ready') }}</x-ui.alert>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach($findings as $f)
                        <li class="flex items-start gap-2"><x-ui.badge :variant="$f['level'] === 'error' ? 'danger' : 'warning'">{{ __('ui.studio.level_'.$f['level']) }}</x-ui.badge>
                            <span>{{ __('ui.studio.readiness_msg.'.$f['code'], $f['params']) }}
                                @if($f['content_id'])<a class="text-link" href="{{ route('edit_course_curriculum', $course->id) }}">→</a>@endif</span></li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        @if(! empty($insights))
        <x-ui.card class="space-y-3 lg:col-span-2">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.insights') }}</h2>
            <ul class="space-y-2 text-sm">@foreach($insights as $s)<li class="flex gap-2"><x-ui.badge variant="info">{{ __('ui.studio.level_warning') }}</x-ui.badge><span>{{ __('ui.studio.insight_msg.'.$s['code'], $s['params']) }}</span></li>@endforeach</ul>
        </x-ui.card>
        @endif

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.versions') }}</h2>
            <form method="POST" action="{{ route('studio.versions.save', $course->id) }}" class="flex gap-2">@csrf
                <x-ui.input name="note" :placeholder="__('ui.studio.version_note')" maxlength="200" /><x-ui.button type="submit" size="sm">{{ __('ui.studio.save_version') }}</x-ui.button></form>
            <ul class="divide-y divide-line-2 text-sm">
                @forelse($versions as $v)
                    <li class="flex items-center justify-between gap-2 py-2"><span>{{ $v->note }} <span class="text-xs text-muted">{{ $v->created_at->diffForHumans() }} · {{ $people[$v->user_id] ?? '' }}</span></span>
                        <form method="POST" action="{{ route('studio.versions.restore', $v->id) }}">@csrf<x-ui.button type="submit" variant="ghost" size="sm" icon="undo">{{ __('ui.studio.restore') }}</x-ui.button></form></li>
                @empty
                    <li class="py-2 text-muted">{{ __('ui.my.empty') }}</li>
                @endforelse
            </ul>
            <p class="text-xs text-muted">{{ __('ui.studio.restore_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.template') }}</h2>
            <form method="POST" action="{{ route('studio.template.save', $course->id) }}" class="space-y-3">@csrf
                <x-ui.field name="name" :label="__('ui.org.name')"><x-ui.input name="name" :value="$course->title" required /></x-ui.field>
                <x-ui.field name="description" :label="__('ui.studio.description')"><x-ui.input name="description" maxlength="500" /></x-ui.field>
                <x-ui.field name="scope" :label="__('ui.studio.scope')"><x-ui.select name="scope">
                    <option value="personal">{{ __('ui.studio.scope_personal') }}</option>
                    @can('courses.approve')<option value="company">{{ __('ui.studio.scope_company') }}</option><option value="global">{{ __('ui.studio.scope_global') }}</option>@endcan
                </x-ui.select></x-ui.field>
                <x-ui.button type="submit" size="sm" variant="outline">{{ __('ui.studio.save_template') }}</x-ui.button>
            </form>
        </x-ui.card>

        @if(auth()->user()->isAdmin() || auth()->user()->can('courses.approve') || get_option('lms_settings.instructor_can_publish_course'))
        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.schedule') }}</h2>
            <form method="POST" action="{{ route('studio.schedule', $course->id) }}" class="grid gap-3 sm:grid-cols-2">@csrf
                <x-ui.field name="publish_at" :label="__('ui.studio.publish_at')"><x-ui.input name="publish_at" type="datetime-local" :value="$course->publish_at?->format('Y-m-d\\TH:i')" /></x-ui.field>
                <x-ui.field name="unpublish_at" :label="__('ui.studio.unpublish_at')"><x-ui.input name="unpublish_at" type="datetime-local" :value="$course->unpublish_at?->format('Y-m-d\\TH:i')" /></x-ui.field>
                <x-ui.field name="review_due_at" :label="__('ui.studio.review_due')"><x-ui.input name="review_due_at" type="date" :value="$course->review_due_at?->format('Y-m-d')" /></x-ui.field>
                <x-ui.field name="recertify_months" :label="__('ui.studio.recertify')" :hint="__('ui.studio.recertify_hint')"><x-ui.input name="recertify_months" type="number" min="1" max="60" :value="$recertifyMonths" /></x-ui.field>
                <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('ui.common.save') }}</x-ui.button></div>
            </form>
        </x-ui.card>
        @endif

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.studio.history') }}</h2>
            <ul class="space-y-1 text-sm">
                @forelse($reviews as $r)
                    <li>{{ __('ui.studio.decision_'.$r->decision) }} · <span class="text-muted">{{ $people[$r->user_id] ?? '' }}, {{ $r->created_at->diffForHumans() }}</span>@if($r->reason)<br><span class="text-danger-text">{{ $r->reason }}</span>@endif</li>
                @empty
                    <li class="text-muted">{{ __('ui.my.empty') }}</li>
                @endforelse
            </ul>
        </x-ui.card>
    </div>
</div>
@endsection
