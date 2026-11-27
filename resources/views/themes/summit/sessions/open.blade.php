@extends('themes.summit.layouts.app')
@section('title', __('ui.ann.open_title'))
@section('content')
<div class="container-page max-w-5xl space-y-6 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.ann.nav_label') }}</h1>
    @include('themes.summit.sessions._sessions-nav', ['current' => 'open'])
    <p class="text-sm text-muted">{{ __('ui.ann.open_intro') }}</p>
    @if($open->isEmpty())
        <x-ui.card><x-ui.empty-state icon="bullhorn" :title="__('ui.ann.open_none')" /></x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2">@foreach($open as $row)@include('themes.summit.sessions._announcement-card', $row)@endforeach</div>
    @endif

    @if($mine->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-xl font-bold text-heading">{{ __('ui.ann.my_interest') }}</h2>
            <div class="overflow-x-auto"><table class="table-ui">
                <thead><tr><th scope="col">{{ __('ui.sessions.col_name') }}</th><th scope="col">{{ __('ui.ann.closes') }}</th><th scope="col">{{ __('ui.learning.status') }}</th></tr></thead>
                <tbody>@foreach($mine as $i)
                    <tr><td><a href="{{ route('sessions.announcement.show', $i->session_id) }}" class="font-bold text-link hover:underline">{{ $i->session?->title }}</a></td><td>{{ $i->announcement?->closes_at?->translatedFormat('j M Y, H:i') }}</td>
                        <td><x-ui.badge :variant="['interested' => 'info', 'waitlisted' => 'warning', 'declined' => 'neutral'][$i->status] ?? 'neutral'">{{ __('ui.ann.state_'.$i->status) }}</x-ui.badge>@if($i->lnd_note)<span class="block text-xs text-muted">{{ $i->lnd_note }}</span>@endif</td></tr>
                @endforeach</tbody>
            </table></div>
        </section>
    @endif
</div>
@endsection
