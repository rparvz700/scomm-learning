@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.courses'))
@section('content')
<div class="container-page space-y-4 py-6" x-data="{ all: false }">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.manage.group_lnd') }}</h1>
    @include('themes.summit.admin._nav', ['navGroup' => 'lnd'])
    <div data-live-table class="space-y-4">
    <form method="GET" data-table-search class="flex flex-wrap items-end gap-3">
        <x-ui.field name="q" :label="__('ui.search.label')"><x-ui.input type="search" name="q" :value="request('q')" /></x-ui.field>
        <x-ui.field name="filter_status" :label="__('ui.learning.status')"><x-ui.select name="filter_status" class="w-auto"><option value="">—</option>@foreach([1, 2, 3, 4] as $s)<option value="{{ $s }}" @selected((string) request('filter_status') === (string) $s)>{{ __('ui.studio.status_'.$s) }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="filter_by" :label="__('ui.admin.show')"><x-ui.select name="filter_by" class="w-auto"><option value="">—</option><option value="popular" @selected(request('filter_by') === 'popular')>{{ __('ui.catalogue.popular') }}</option><option value="featured" @selected(request('filter_by') === 'featured')>{{ __('ui.catalogue.featured') }}</option></x-ui.select></x-ui.field>
        <x-ui.button type="submit" size="sm">{{ __('ui.catalogue.apply') }}</x-ui.button>
    </form>

    <form method="POST" action="{{ route('admin_courses') }}" class="space-y-3">@csrf
        <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface p-3">
            <x-ui.select name="status" class="!w-48" aria-label="{{ __('ui.admin.set_status') }}">@foreach([1, 2, 3, 4, 0] as $s)<option value="{{ $s }}">{{ __('ui.studio.status_'.$s) }}</option>@endforeach</x-ui.select>
            <x-ui.button type="submit" name="bulk_action_btn" value="update_status" size="sm">{{ __('ui.admin.apply_status') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="mark_as_popular" size="sm" variant="outline">{{ __('ui.admin.mark_popular') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="remove_from_popular" size="sm" variant="ghost">{{ __('ui.admin.unmark_popular') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="mark_as_feature" size="sm" variant="outline">{{ __('ui.admin.mark_featured') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="remove_from_feature" size="sm" variant="ghost">{{ __('ui.admin.unmark_featured') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="delete" size="sm" variant="danger" onclick="return confirm('{{ __('ui.outline.confirm_delete') }}')">{{ __('ui.common.delete') }}</x-ui.button>
        </div>
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col" class="w-10"><input type="checkbox" x-model="all" x-on:change="document.querySelectorAll('.bulk').forEach(c => c.checked = all)" aria-label="{{ __('ui.outline.select') }}"></th><th scope="col">{{ __('ui.studio.course') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th scope="col">{{ __('ui.admin.flags') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($courses as $course)
                <tr><td><input type="checkbox" name="bulk_ids[]" value="{{ $course->id }}" class="bulk" aria-label="{{ $course->title }}"></td>
                    <td><a class="font-bold text-link hover:underline" href="{{ route('course', $course->slug) }}">{{ $course->title }}</a><br><span class="text-xs text-muted">#{{ $course->id }} · {{ $course->author->name }}</span></td>
                    <td><x-ui.badge :variant="['1' => 'success', '2' => 'warning', '3' => 'danger'][(string) $course->status] ?? 'neutral'">{{ __('ui.studio.status_'.(int) $course->status) }}</x-ui.badge></td>
                    <td class="space-x-1">@if($course->is_popular)<x-ui.badge variant="info">{{ __('ui.catalogue.popular') }}</x-ui.badge>@endif @if($course->is_featured)<x-ui.badge variant="mandatory">{{ __('ui.catalogue.featured') }}</x-ui.badge>@endif</td>
                    <td class="text-end"><x-ui.button :href="route('studio.course', $course->id)" variant="outline" size="sm">{{ __('ui.studio.title') }}</x-ui.button></td></tr>
            @empty
                <tr><td colspan="5" class="text-muted">{{ __('ui.my.empty') }}</td></tr>
            @endforelse
            </tbody></table></div>
    </form>
    {{ $courses->links() }}
    </div>
</div>
@endsection
