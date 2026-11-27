@props(['current'])
@php
    $isManager = \Illuminate\Support\Facades\Cache::remember('has-reports:'.auth()->id(), 300, fn () => auth()->user()->reports()->exists());
    $tabs = array_filter([
        'open' => [__('ui.ann.open_title'), route('sessions.open')],
        'team' => $isManager ? [__('ui.ann.team_title'), route('sessions.team')] : null,
    ]);
@endphp
@if(count($tabs) > 1)
    <nav aria-label="{{ __('ui.ann.nav_label') }}" class="flex flex-wrap gap-1 border-b border-line">
        @foreach($tabs as $key => [$label, $href])
            <a href="{{ $href }}" @if($current === $key) aria-current="page" @endif
               class="-mb-px border-b-2 px-4 py-2.5 text-sm font-bold {{ $current === $key ? 'border-brand text-heading' : 'border-transparent text-muted hover:text-ink' }}">{{ $label }}</a>
        @endforeach
    </nav>
@endif
