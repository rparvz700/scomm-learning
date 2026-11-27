@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.categories'))
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.manage.group_lnd') }}</h1>
    @include('themes.summit.admin._nav', ['navGroup' => 'lnd'])
    <div class="flex justify-end"><x-ui.button :href="route('category_create')" size="sm" icon="plus">{{ __('ui.admin.add_category') }}</x-ui.button></div>
    @forelse($categories as $category)
        <x-ui.card class="space-y-2">
            @include('themes.summit.admin.categories._row', ['category' => $category, 'depth' => 0])
            @foreach($category->sub_categories as $sub)
                <div class="ms-6 border-s border-line ps-3">@include('themes.summit.admin.categories._row', ['category' => $sub, 'depth' => 1])
                    @foreach($sub->sub_categories as $leaf)<div class="ms-6 border-s border-line ps-3">@include('themes.summit.admin.categories._row', ['category' => $leaf, 'depth' => 2])</div>@endforeach</div>
            @endforeach
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state icon="folder" :title="__('ui.my.empty')" /></x-ui.card>
    @endforelse
    {{ $categories->links() }}
</div>
@endsection
