{{-- The person's state for one announcement and the button that fits it. Needs $announcement, $interest (or null), $left (seats left or null). --}}
@php($state = $interest && $interest->status !== 'withdrawn' ? $interest->status : null)
@if($state === 'approved')
    <div class="flex flex-wrap items-center gap-2"><x-ui.badge variant="success" icon="check">{{ __('ui.ann.state_approved') }}</x-ui.badge><a href="{{ route('sessions.show', $announcement->session_id) }}" class="text-sm font-bold text-link hover:underline">{{ __('ui.ann.see_session') }}</a></div>
@elseif($state === 'declined')
    <div class="space-y-1"><x-ui.badge>{{ __('ui.ann.state_declined') }}</x-ui.badge>@if($interest->lnd_note)<p class="text-xs text-muted">{{ $interest->lnd_note }}</p>@endif</div>
@elseif($state === 'interested' || $state === 'waitlisted')
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.badge :variant="$state === 'waitlisted' ? 'warning' : 'info'" icon="check">{{ __('ui.ann.state_'.$state) }}</x-ui.badge>
        <form method="post" action="{{ route('sessions.interest.withdraw', $announcement->session_id) }}">@csrf @method('DELETE')<button type="submit" class="cursor-pointer text-sm font-bold text-link hover:underline">{{ __('ui.ann.withdraw') }}</button></form>
    </div>
    @if($state === 'waitlisted' && $interest->lnd_note)<p class="mt-1 text-xs text-muted">{{ $interest->lnd_note }}</p>@endif
@elseif($announcement->isOpen())
    <form method="post" action="{{ route('sessions.interest.store', $announcement->session_id) }}" class="flex flex-wrap items-center gap-2">@csrf
        <x-ui.button type="submit" size="sm" icon="hand-paper">{{ $left === 0 ? __('ui.ann.join_waiting') : __('ui.ann.im_interested') }}</x-ui.button>
        @if($left === 0)<span class="text-xs text-muted">{{ __('ui.ann.seats_full') }}</span>@endif
    </form>
@else
    <x-ui.badge>{{ __('ui.ann.state_closed') }}</x-ui.badge>
@endif
