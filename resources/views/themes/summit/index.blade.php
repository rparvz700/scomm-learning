@extends('themes.summit.layouts.app')
@section('title', __('ui.nav.home'))
@section('content')
@php
    $half = (array) config('home.half', ['leaderboard', 'sessions']);
    // the branding band is full width; everything else sits in the page container, and two half-width sections that follow each other share a row
    $segments = [];
    foreach ($widgets as $w) {
        if ($w['key'] === 'pulse') { $segments[] = ['band' => $w]; continue; }
        $last = count($segments) - 1;
        if ($last < 0 || ! isset($segments[$last]['rows'])) { $segments[] = ['rows' => []]; $last = count($segments) - 1; }
        $rows = &$segments[$last]['rows'];
        $r = count($rows) - 1;
        if (in_array($w['key'], $half, true) && $r >= 0 && $rows[$r]['pair'] && count($rows[$r]['items']) === 1) { $rows[$r]['items'][] = $w; }
        else { $rows[] = ['pair' => in_array($w['key'], $half, true), 'items' => [$w]]; }
        unset($rows);
    }
@endphp
@include('themes.summit.home._banner', ['slides' => $slides])

@foreach($segments as $segment)
    @if(isset($segment['band']))
        @include('themes.summit.home.pulse', ['d' => $segment['band']['data']])
    @else
        <div class="container-page space-y-16 py-14 sm:space-y-24 sm:py-20">
            @foreach($segment['rows'] as $row)
                @if(count($row['items']) === 2)
                    <div class="grid gap-10 lg:grid-cols-2">@foreach($row['items'] as $w)@include('themes.summit.home.'.$w['key'], ['d' => $w['data']])@endforeach</div>
                @else
                    @include('themes.summit.home.'.$row['items'][0]['key'], ['d' => $row['items'][0]['data']])
                @endif
            @endforeach
        </div>
    @endif
@endforeach
@endsection
