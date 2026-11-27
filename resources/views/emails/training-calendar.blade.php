<x-mail::message>
# {{ __('ui.sessions.mail_greeting', ['name' => $name]) }}

{{ __('ui.sessions.mail_intro', ['month' => $monthLabel]) }}

@foreach($items as $item)
**{{ $item['title'] }}**  
{{ $item['dates'] }}@if(! empty($item['location'])) · {{ $item['location'] }}@endif  
{{ implode(', ', $item['people']) }}

@endforeach
<x-mail::button :url="route('enrolled_courses', ['tab' => 'surveys'])">
{{ __('ui.sessions.mail_button') }}
</x-mail::button>

{{ __('ui.sessions.mail_regards') }}
</x-mail::message>
