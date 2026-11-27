@extends('themes.summit.layouts.app')
@section('title', __('ui.ann.list_title'))
@section('content')
<div class="container-page space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), __('ui.ann.list_title') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.ann.list_title') }}</h1>
    <p class="text-sm text-muted">{{ __('ui.ann.list_intro') }}</p>
    <div data-live-table class="space-y-4">
        <x-ui.table-search :total="$announcements->total()" />
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col">{{ __('ui.sessions.col_name') }}</th><th scope="col">{{ __('ui.learning.status') }}</th><th scope="col">{{ __('ui.ann.closes') }}</th><th scope="col">{{ __('ui.ann.col_interested') }}</th><th scope="col">{{ __('ui.ann.col_approved') }}</th><th scope="col">{{ __('ui.ann.col_waiting') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($announcements as $a)
                <tr>
                    <td><a href="{{ route('sessions.interests', $a->session_id) }}" class="font-bold text-link hover:underline">{{ $a->session?->title }}</a></td>
                    <td><x-ui.badge :variant="$a->status === 'open' ? ($a->isOpen() ? 'success' : 'warning') : 'neutral'">{{ $a->status === 'open' && ! $a->isOpen() ? __('ui.ann.state_closed') : __('ui.ann.state_'.$a->status) }}</x-ui.badge></td>
                    <td>{{ $a->closes_at->translatedFormat('j M Y, H:i') }}</td>
                    <td>{{ $a->interested_count }}</td><td>{{ $a->approved_count }}@if($a->seats !== null) / {{ $a->seats }}@endif</td><td>{{ $a->waiting_count }}</td>
                    <td class="text-end"><x-ui.button :href="route('sessions.announce', $a->session_id)" size="sm" variant="outline">{{ __('ui.common.edit') }}</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="bullhorn" :title="request('q') ? __('ui.table.empty_search') : __('ui.ann.list_none')" /></td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $announcements->links() }}
    </div>
</div>
@endsection
