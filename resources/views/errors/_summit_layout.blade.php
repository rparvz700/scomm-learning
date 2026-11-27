@extends('themes.summit.layouts.guest')
@php($code = trim($__env->yieldContent('code')))
@section('title', __('ui.errors.'.$code.'.title'))
@section('content')
<x-ui.card>
    <x-ui.empty-state icon="exclamation-triangle" :title="__('ui.errors.'.$code.'.title')" :text="__('ui.errors.'.$code.'.text')">
        <div class="flex gap-2">
            <x-ui.button :href="url('/')">{{ __('ui.errors.home') }}</x-ui.button>
            <x-ui.button variant="outline" onclick="history.back()">{{ __('ui.errors.back') }}</x-ui.button>
        </div>
    </x-ui.empty-state>
</x-ui.card>
@endsection
