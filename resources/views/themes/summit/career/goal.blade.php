@extends('themes.summit.layouts.app')
@section('title', __('ui.career.goal_title'))
@section('content')
<div class="container-page max-w-3xl space-y-6 py-8">
    <x-ui.breadcrumb :items="[__('ui.career.title') => route('career.index'), __('ui.career.goal_title') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.career.goal_title') }}</h1>
    <x-ui.card class="space-y-3">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="font-bold text-ink">{{ __('ui.career.q_direction') }}</dt><dd class="text-muted">{{ __('ui.career.dir_'.$goal->direction) }}</dd></div>
            <div><dt class="font-bold text-ink">{{ __('ui.career.q_role_family') }}</dt><dd class="text-muted">{{ $goal->role_family ? __('ui.career.family_'.$goal->role_family) : '—' }}</dd></div>
            <div><dt class="font-bold text-ink">{{ __('ui.career.areas') }}</dt><dd class="flex flex-wrap gap-1">@foreach($areas as $a)<x-ui.badge>{{ $a->name() }}</x-ui.badge>@endforeach</dd></div>
            <div><dt class="font-bold text-ink">{{ __('ui.career.path') }}</dt><dd class="text-muted">@if($goal->path)<a class="font-bold text-link hover:underline" href="{{ route('paths.show', $goal->path->id) }}">{{ $goal->path->title }}</a>@else {{ __('ui.career.no_path_chosen') }} @endif</dd></div>
        </dl>
        <div class="flex flex-wrap gap-2"><x-ui.button :href="route('career.step', 1)" variant="outline" icon="redo">{{ __('ui.career.retake') }}</x-ui.button><x-ui.button :href="route('career.result')" variant="ghost">{{ __('ui.career.see_result') }}</x-ui.button></div>
    </x-ui.card>

    <x-ui.card class="space-y-3">
        <h2 class="text-lg font-bold text-heading"><x-ui.icon name="lock" /> {{ __('ui.career.privacy') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.career.privacy_text') }}</p>
        @if($manager)
            <form method="post" action="{{ route('career.share') }}" class="space-y-2">@csrf
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="share" value="1" class="mt-1" @checked($goal->share_with_manager)><span><span class="font-bold text-ink">{{ __('ui.career.share', ['name' => $manager->name]) }}</span><span class="block text-xs text-muted">{{ __('ui.career.share_hint') }}</span></span></label>
                <x-ui.button type="submit" size="sm" variant="outline">{{ __('ui.common.save') }}</x-ui.button>
            </form>
        @else
            <p class="text-sm text-muted">{{ __('ui.career.no_manager') }}</p>
        @endif
        <form method="post" action="{{ route('career.clear') }}" onsubmit="return confirm(@js(__('ui.career.clear_confirm')))">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost" icon="trash">{{ __('ui.career.clear') }}</x-ui.button></form>
    </x-ui.card>
</div>
@endsection
