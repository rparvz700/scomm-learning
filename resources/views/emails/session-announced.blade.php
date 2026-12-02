@php($letter = \App\Services\Training\AnnouncementLetter::build($announcement))
<x-mail::message>
# {{ $letter['greeting'] }}

@if($letter['intro'])
{{ \App\Support\LightText::plain($letter['intro']) }}

@endif
@if($coverData ?? null)
<img src="{{ $message->embedData($coverData['bytes'], $coverData['name'], $coverData['mime']) }}" alt="" style="max-width:100%;height:auto;border-radius:6px;">

@endif
## {{ $announcement->session->title }}

## {{ __('ui.ann.event_details') }}

@foreach($letter['speakers'] as $sp)
- **{{ $letter['speakers']->count() > 1 ? __('ui.ann.speakers') : __('ui.ann.speaker') }}:** {{ \App\Services\Training\AnnouncementLetter::speakerLine($sp) }}
@endforeach
@if($letter['venue'])
- **{{ __('ui.ann.venue') }}:** {{ $letter['venue'] }}@if($letter['venue_note']) ({{ $letter['venue_note'] }})@endif

@endif
@if($letter['dates'])
- **{{ __('ui.ann.date') }}:** {{ implode(' · ', $letter['dates']) }}
@endif
@if($letter['times'])
- **{{ __('ui.ann.time') }}:** {{ implode(' · ', $letter['times']) }}
@endif
- **{{ __('ui.ann.deadline') }}:** {{ $letter['deadline'] }}
@if($letter['seats'] !== null)
- **{{ __('ui.ann.seats') }}:** {{ $letter['seats'] }}
@endif
@if($letter['nomination'])
- **{{ __('ui.ann.nomination_link') }}:** {{ $letter['nomination']['url'] }}
@endif
@if($letter['contact'])
- **{{ __('ui.ann.contact') }}:** {{ collect($letter['contact'])->implode(' · ') }}
@endif

@if($letter['key_areas'])
## {{ __('ui.ann.key_areas') }}

@foreach($letter['key_areas'] as $line)
- {{ \App\Support\LightText::plain($line) }}
@endforeach

@endif
@if($letter['notes'])
## {{ __('ui.ann.important_notes') }}

@foreach($letter['notes'] as $line)
- {{ \App\Support\LightText::plain($line) }}
@endforeach

@endif
<x-mail::button :url="route('sessions.announcement.show', $announcement->session_id)">
{{ __('ui.ann.mail_button') }}
</x-mail::button>

@if($letter['nomination'])
<x-mail::button :url="$letter['nomination']['url']" color="success">
{{ $letter['nomination']['label'] }}
</x-mail::button>

@endif
**{{ \App\Support\LightText::plain($letter['closing']) }}**

{{ __('ui.ann.regards') }}  
**{{ $letter['signature'] }}**
</x-mail::message>
