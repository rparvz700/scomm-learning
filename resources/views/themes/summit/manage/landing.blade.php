@extends('themes.summit.layouts.app')
@section('title', __('ui.manage.group_'.$group))
@section('content')
<div class="container-page space-y-6 py-6">
    <x-ui.breadcrumb :items="[__('ui.manage.title') => null, __('ui.manage.group_'.$group) => null]" />
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-3xl font-bold text-heading">{{ __('ui.manage.group_'.$group) }}</h1><p class="mt-1 text-sm text-muted">{{ __('ui.manage.intro_'.$group) }}</p></div>
        @if($quick)
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('ui.manage.quick') }}">
                @foreach($quick as $i => $action)<x-ui.button :href="$action['href']" :variant="$i === 0 ? 'primary' : 'outline'" size="sm" :icon="$action['icon']">{{ $action['label'] }}</x-ui.button>@endforeach
            </div>
        @endif
    </div>

    @include('themes.summit.manage._todo', ['group' => $group])

    @if($chart)@include('themes.summit.manage._enrolments_chart')@endif

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach($sections as $section => $items)
            <x-ui.card class="space-y-3">
                <h2 class="text-sm font-bold uppercase text-muted">{{ __('ui.manage.sec_'.$section) }}</h2>
                <ul class="space-y-1">
                    @foreach($items as $item)
                        <li>
                            <a href="{{ $item['href'] }}" class="flex items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm text-ink hover:bg-surface-alt">
                                <span class="flex items-center gap-2"><x-ui.icon :name="$item['icon']" class="text-muted" /> {{ $item['label'] }}</span>
                                @if($item['count'] > 0)<x-ui.badge variant="info">{{ $item['count'] }}</x-ui.badge>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endforeach
    </div>
</div>
@endsection
