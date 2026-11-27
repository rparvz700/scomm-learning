@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.posts'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6" x-data="{ all: false }">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.manage.group_lnd') }}</h1>
    @include('themes.summit.admin._nav', ['navGroup' => 'lnd'])
    <div class="flex justify-end"><x-ui.button :href="route('create_post')" size="sm" icon="plus">{{ __('ui.admin.add') }}</x-ui.button></div>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$posts->total()" />
    <form method="POST" action="{{ route('posts') }}" class="space-y-3">@csrf
        <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface p-3">
            <x-ui.select name="status" class="!w-48" aria-label="{{ __('ui.admin.set_status') }}"><option value="1">{{ __('ui.paths.status_published') }}</option><option value="0">{{ __('ui.paths.status_draft') }}</option></x-ui.select>
            <x-ui.button type="submit" name="bulk_action_btn" value="update_status" size="sm">{{ __('ui.admin.apply_status') }}</x-ui.button>
            <x-ui.button type="submit" name="bulk_action_btn" value="delete" size="sm" variant="danger" onclick="return confirm('{{ __('ui.outline.confirm_delete') }}')">{{ __('ui.common.delete') }}</x-ui.button>
        </div>
        <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th class="w-10"><input type="checkbox" x-model="all" x-on:change="document.querySelectorAll('.bulk').forEach(c => c.checked = all)" aria-label="{{ __('ui.outline.select') }}"></th><th scope="col">{{ __('ui.admin.title') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th scope="col">{{ __('ui.admin.date') }}</th></tr></thead><tbody>
            @forelse($posts as $post)
                <tr><td><input type="checkbox" name="bulk_ids[]" value="{{ $post->id }}" class="bulk" aria-label="{{ $post->title }}"></td><td><a class="font-bold text-link hover:underline" href="{{ route('edit_post', $post->id) }}">{{ $post->title }}</a><br><a class="text-xs text-muted hover:underline" href="{{ route('post', $post->slug) }}">/{{ $post->slug }}</a></td>
                    <td><x-ui.badge :variant="$post->status ? 'success' : 'neutral'">{{ $post->status ? __('ui.paths.status_published') : __('ui.paths.status_draft') }}</x-ui.badge></td><td>{{ $post->created_at?->translatedFormat('j M Y') }}</td></tr>
            @empty<tr><td colspan="4" class="text-muted">{{ __('ui.my.empty') }}</td></tr>@endforelse</tbody></table></div>
    </form>
    {{ $posts->links() }}
</div>
</div>
@endsection
