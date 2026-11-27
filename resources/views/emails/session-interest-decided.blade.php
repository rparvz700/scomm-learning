<x-mail::message>
# {{ __('ui.ann.mail_greeting', ['name' => $name]) }}

{{ __('ui.ann.mail_decided_'.$kind, ['title' => $session->title]) }}

@if($note)
> {{ $note }}

@endif
<x-mail::button :url="$kind === 'approved' ? route('sessions.show', $session->id) : route('sessions.announcement.show', $session->id)">
{{ $kind === 'approved' ? __('ui.ann.mail_open_session') : __('ui.ann.mail_open_announcement') }}
</x-mail::button>

{{ __('ui.sessions.mail_regards') }}
</x-mail::message>
