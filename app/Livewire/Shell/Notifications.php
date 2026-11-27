<?php

namespace App\Livewire\Shell;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Livewire\Component;

/** Bell in the header: unread count, latest notices, mark as read. */
class Notifications extends Component
{
    public function markAllRead(): void
    {
        auth()->user()?->unreadNotifications()->update(['read_at' => now()]);
    }

    public function open(string $id)
    {
        $notice = auth()->user()?->notifications()->whereKey($id)->first();
        $notice?->markAsRead();

        $url = $notice?->data['url'] ?? null;

        return $url && str_starts_with($url, url('/')) ? redirect($url) : null;
    }

    public function getUnreadProperty(): int
    {
        return auth()->user()?->unreadNotifications()->count() ?? 0;
    }

    /** @return Collection<int, DatabaseNotification> */
    public function getLatestProperty(): Collection
    {
        return auth()->user()?->notifications()->limit(8)->get() ?? collect();
    }

    public function render()
    {
        return view('livewire.shell.notifications');
    }
}
