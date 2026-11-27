<!DOCTYPE html>
<html lang="{{ $letter['locale'] }}"><head><meta charset="UTF-8"><title>{{ $letter['session']->title }}</title>
<style>
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; line-height: 1.55; color: #232835; margin: 34px; }
  h1 { color: #2b388f; font-size: 22px; margin: 0 0 4px; }
  h2 { color: #2b388f; font-size: 15px; margin: 18px 0 6px; padding-left: 8px; border-left: 4px solid #26a9e0; }
  .sub { color: #666; margin: 0 0 14px; }
  .greeting { font-weight: bold; font-size: 14px; color: #2b388f; }
  ul { margin: 0; padding-left: 18px; } li { margin-bottom: 3px; }
  mark { background: #ffe27a; padding: 0 3px; font-weight: bold; }
  img.cover { width: 100%; margin: 10px 0; }
  .foot { margin-top: 22px; color: #888; font-size: 10px; border-top: 1px solid #d9dbe8; padding-top: 8px; }
</style></head>
<body>
@php($s = $letter['session'])
<h1>{{ $s->title }}</h1>
<p class="sub">@if($s->focus){{ $s->focus }} · @endif{{ __('ui.sessions.mode_'.$s->mode) }}</p>
<p class="greeting">{{ $letter['greeting'] }}</p>
@if($letter['intro_html'])<p>{!! $letter['intro_html'] !!}</p>@endif
@if($coverData)<img class="cover" src="{{ $coverData }}" alt="">@endif

<h2>{{ __('ui.ann.event_details') }}</h2>
<ul>
    @foreach($letter['speakers'] as $sp)<li><strong>{{ $letter['speakers']->count() > 1 ? __('ui.ann.speakers') : __('ui.ann.speaker') }}:</strong> {{ \App\Services\Training\AnnouncementLetter::speakerLine($sp) }}</li>@endforeach
    @if($letter['venue'])<li><strong>{{ __('ui.ann.venue') }}:</strong> {{ $letter['venue'] }}@if($letter['venue_note']) ({{ $letter['venue_note'] }})@endif</li>@endif
    @if($letter['dates'])<li><strong>{{ __('ui.ann.date') }}:</strong> {{ implode(' · ', $letter['dates']) }}</li>@endif
    @if($letter['times'])<li><strong>{{ __('ui.ann.time') }}:</strong> {{ implode(' · ', $letter['times']) }}</li>@endif
    <li><strong>{{ __('ui.ann.deadline') }}:</strong> <mark>{{ $letter['deadline'] }}</mark></li>
    @if($letter['seats'] !== null)<li><strong>{{ __('ui.ann.seats') }}:</strong> {{ $letter['seats'] }}</li>@endif
    @if($letter['nomination'])<li><strong>{{ __('ui.ann.nomination_link') }}:</strong> {{ $letter['nomination']['url'] }}</li>@endif
    @if($letter['contact'])<li><strong>{{ __('ui.ann.contact') }}:</strong> {{ collect($letter['contact'])->implode(' · ') }}</li>@endif
</ul>
@if($letter['key_areas'])<h2>{{ __('ui.ann.key_areas') }}</h2><ul>@foreach($letter['key_areas'] as $l)<li>{!! \App\Support\LightText::html($l) !!}</li>@endforeach</ul>@endif
@if($letter['notes'])<h2>{{ __('ui.ann.important_notes') }}</h2><ul>@foreach($letter['notes'] as $l)<li>{!! \App\Support\LightText::html($l) !!}</li>@endforeach</ul>@endif
<p><strong>{!! $letter['closing_html'] !!}</strong></p>
<p>{{ __('ui.ann.regards') }}<br><strong>{{ $letter['signature'] }}</strong></p>
<p class="foot">{{ config('app.name') }} · {{ now()->format('j F Y') }}</p>
</body></html>
