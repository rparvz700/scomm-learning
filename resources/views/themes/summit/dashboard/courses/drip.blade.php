@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.tab_drip'))
@php($sections = $course->sections()->orderBy('sort_order')->get())
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    @include('themes.summit.dashboard.courses._nav')
    <p class="text-sm text-muted">{{ __('ui.inst.drip_hint') }}</p>
    <form method="POST" action="" class="space-y-4">@csrf
        @foreach($sections as $section)
            <x-ui.card class="space-y-3"><h2 class="font-bold text-heading">{{ $section->section_name }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field :label="__('ui.inst.unlock_date')"><x-ui.input :name="'section['.$section->id.'][unlock_date]'" type="date" :value="$section->unlock_date ? \Carbon\Carbon::parse($section->unlock_date)->format('Y-m-d') : ''" /></x-ui.field>
                    <x-ui.field :label="__('ui.inst.unlock_days')"><x-ui.input :name="'section['.$section->id.'][unlock_days]'" type="number" min="0" :value="$section->unlock_days" /></x-ui.field>
                </div></x-ui.card>
        @endforeach
        <x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button>
    </form>
</div>
@endsection
