@extends('themes.summit.layouts.app')
@section('title', __('ui.career.title'))
@section('content')
@php($current = $field === 'skill_area_ids' ? array_map('strval', (array) $goal->skill_area_ids) : (string) $goal->{$field})
<div class="container-page max-w-2xl space-y-5 py-8">
    <div class="space-y-2">
        <p class="text-sm font-bold text-muted">{{ __('ui.career.step_of', ['n' => $n, 'total' => $total]) }}</p>
        <x-ui.progress :value="(int) round(($n - 1) / $total * 100)" :label="__('ui.career.title')" />
    </div>
    <form method="post" action="{{ route('career.step.save', $n) }}" class="space-y-5">@csrf
        <fieldset class="space-y-3">
            <legend><h1 class="text-2xl font-bold text-heading">{{ __('ui.career.q_'.$field) }}@if($required) <span class="text-danger-text" aria-hidden="true">*</span>@endif</h1></legend>
            <p class="text-sm text-muted">{{ __('ui.career.qh_'.$field) }}</p>
            @error($field)<p class="text-sm font-bold text-danger-text" role="alert"><x-ui.icon name="exclamation-circle" /> {{ $message }}</p>@enderror
            @error('skill_area_ids.*')<p class="text-sm font-bold text-danger-text" role="alert">{{ $message }}</p>@enderror

            @if($field === 'skill_area_ids')
                <div class="grid gap-2 sm:grid-cols-2" x-data="{ picked: @js($current), max: {{ $max }} }">
                    @foreach($areas as $a)
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line bg-surface p-3 text-base hover:bg-surface-2 has-[:checked]:border-brand has-[:checked]:bg-surface-2">
                            <input type="checkbox" name="skill_area_ids[]" value="{{ $a->id }}" x-model="picked" :disabled="!picked.includes('{{ $a->id }}') && picked.length >= max" class="size-4">
                            <span class="font-bold text-ink">{{ $a->name() }}</span>
                        </label>
                    @endforeach
                    <p class="text-xs text-muted sm:col-span-2" aria-live="polite" x-text="@js(__('ui.career.picked')).replace(':n', picked.length).replace(':max', max)"></p>
                </div>
            @else
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach($options as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line bg-surface p-3 text-base hover:bg-surface-2 has-[:checked]:border-brand has-[:checked]:bg-surface-2">
                            <input type="radio" name="{{ $field }}" value="{{ $value }}" @checked($current === (string) $value) class="size-4">
                            <span class="font-bold text-ink">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>
        <div class="flex flex-wrap items-center gap-2">
            @if($n > 1)<x-ui.button type="submit" name="action" value="back" variant="ghost" icon="angle-left" formnovalidate>{{ __('ui.career.back') }}</x-ui.button>@endif
            <x-ui.button type="submit" name="action" value="next" icon="angle-right" class="ms-auto">{{ $n >= $total ? __('ui.career.show_paths') : __('ui.career.next') }}</x-ui.button>
            @unless($required)<x-ui.button type="submit" name="action" value="skip" variant="outline">{{ __('ui.career.skip') }}</x-ui.button>@endunless
        </div>
    </form>
</div>
@endsection
