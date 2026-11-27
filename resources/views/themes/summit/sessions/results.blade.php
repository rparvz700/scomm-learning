@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
<div class="container-page max-w-5xl space-y-6 py-6">
    @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'results'])

    <div class="grid gap-6 md:grid-cols-2">
        @foreach(['participant' => 'results_participants', 'manager' => 'results_managers'] as $audience => $title)
            @php($s = $summary[$audience])
            <x-ui.card class="space-y-4">
                <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.'.$title) }}</h2>
                <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-muted">{{ __('ui.sessions.res_submitted') }}</dt><dd class="text-2xl font-bold text-heading">{{ $s['submitted'] }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('ui.sessions.res_pending') }}</dt><dd class="text-2xl font-bold text-heading">{{ $s['pending'] }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('ui.sessions.res_not_attended') }}</dt><dd class="text-2xl font-bold text-heading">{{ $s['not_attended'] }}</dd></div>
                    <div><dt class="text-xs text-muted">{{ __('ui.sessions.res_index') }}</dt><dd class="text-2xl font-bold text-brand">{{ $s['index'] !== null ? number_format($s['index'], 2) : '—' }}</dd></div>
                </dl>
                @if($s['kpis']->isNotEmpty())
                    <div class="space-y-2">
                        @foreach($s['kpis'] as $kpiId => $mean)
                            <div>
                                <div class="flex justify-between text-xs"><span class="text-ink">{{ $kpis[$kpiId]->name ?? '#'.$kpiId }}</span><span class="font-bold text-heading">{{ number_format($mean, 2) }}</span></div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-progress-track" role="img" aria-label="{{ $kpis[$kpiId]->name ?? '' }}: {{ number_format($mean, 2) }} / 5"><span class="block h-full bg-progress" style="width: {{ min(100, $mean * 20) }}%"></span></div>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($s['comments']->isNotEmpty())
                    <div class="space-y-2">
                        <h3 class="text-sm font-bold text-heading">{{ __('ui.sessions.res_comments') }}</h3>
                        @foreach($s['comments'] as $comment)
                            <blockquote class="rounded-sm bg-surface-alt p-3 text-sm text-ink">{{ $comment->open_text }}<footer class="mt-1 text-xs text-muted">{{ $comment->user->name ?? $comment->email }}</footer></blockquote>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        @endforeach
    </div>
</div>
@endsection
