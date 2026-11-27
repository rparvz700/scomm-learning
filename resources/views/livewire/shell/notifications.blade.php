<div wire:poll.60s>
    <x-ui.dropdown width="w-80">
        <x-slot:trigger>
            <button type="button" class="relative cursor-pointer rounded-sm p-2 text-xl text-white hover:bg-white/15" aria-label="{{ __('ui.notifications.title') }}">
                <i class="la la-bell" aria-hidden="true"></i>
                @if($this->unread > 0)
                    <span class="absolute -end-0.5 top-0 min-w-4 rounded-full bg-accent px-1 text-center text-[10px] font-bold leading-4 text-on-accent">{{ $this->unread > 9 ? '9+' : $this->unread }}</span>
                @endif
            </button>
        </x-slot:trigger>
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <span class="font-bold">{{ __('ui.notifications.title') }}</span>
            @if($this->unread > 0)<button type="button" wire:click="markAllRead" class="cursor-pointer text-xs text-link">{{ __('ui.notifications.mark_read') }}</button>@endif
        </div>
        @forelse($this->latest as $notice)
            <button type="button" wire:click="open('{{ $notice->id }}')" class="flex w-full cursor-pointer items-start gap-3 border-b border-line-2 px-4 py-3 text-start text-sm hover:bg-surface-2 {{ $notice->read_at ? 'text-muted' : 'text-ink' }}">
                <i class="la la-{{ ['assigned' => 'tasks', 'completed' => 'check-circle', 'reminder' => 'clock', 'review_requested' => 'clipboard-check', 'approved' => 'check-circle', 'rejected' => 'undo', 'review_due' => 'calendar-check', 'recertify' => 'redo', 'announcement' => 'bullhorn', 'study_reminder' => 'clock', 'session_added' => 'calendar-plus', 'session_reminder' => 'calendar-alt', 'survey_open' => 'clipboard-check', 'badge_earned' => 'award', 'level_up' => 'level-up-alt', 'team_survey_open' => 'clipboard-check'][$notice->data['kind']] ?? 'bell' }} mt-0.5 text-lg" aria-hidden="true"></i>
                <span class="min-w-0">
                    <span class="block">{{ __('ui.notifications.kind.'.$notice->data['kind'], ['item' => match ($notice->data['kind']) { 'badge_earned' => __('ui.badges.'.$notice->data['item'].'.name'), 'level_up' => __('ui.ach_levels.'.$notice->data['item']), default => $notice->data['item'] }, 'due' => $notice->data['due'] ?? '', 'note' => $notice->data['note'] ?? '']) }}</span>
                    <span class="text-xs text-muted">{{ $notice->created_at->diffForHumans() }}</span>
                </span>
            </button>
        @empty
            <x-ui.empty-state icon="bell-slash" :title="__('ui.notifications.empty')" class="py-8" />
        @endforelse
    </x-ui.dropdown>
</div>
