@props(['session', 'active'])
@php
    $user = auth()->user();
    $manage = $user->can('sessions.manage');
    $tabs = array_filter([
        'view' => ['label' => __('ui.sessions.view'), 'href' => route('sessions.show', $session->id)],
        'details' => $manage ? ['label' => __('ui.sessions.tab_details'), 'href' => route('sessions.edit', $session->id)] : null,
        'announce' => $manage ? ['label' => __('ui.ann.tab'), 'href' => route('sessions.announce', $session->id)] : null,
        'interest' => $manage ? ['label' => __('ui.ann.tab_interest'), 'href' => route('sessions.interests', $session->id)] : null,
        'participants' => $manage ? ['label' => __('ui.sessions.tab_participants'), 'href' => route('sessions.participants', $session->id)] : null,
        'attendance' => ['label' => __('ui.sessions.tab_attendance'), 'href' => route('sessions.attendance', $session->id)],
        'results' => $manage ? ['label' => __('ui.sessions.tab_results'), 'href' => route('sessions.results', $session->id)] : null,
    ]);
@endphp
<div class="space-y-3">
    <x-ui.breadcrumb :items="[__('ui.sessions.title') => route('sessions.index'), $session->title => route('sessions.show', $session->id)]" />
    <h1 class="text-2xl font-bold text-heading">{{ $session->title }}</h1>
    <nav class="flex gap-1 overflow-x-auto border-b border-line" aria-label="{{ __('ui.sessions.manage') }}">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tab['href'] }}" @class(['whitespace-nowrap border-b-2 px-4 py-2 text-sm font-bold', 'border-brand text-brand' => $active === $key, 'border-transparent text-muted hover:text-ink' => $active !== $key]) @if($active === $key) aria-current="page" @endif>{{ $tab['label'] }}</a>
        @endforeach
    </nav>
</div>
