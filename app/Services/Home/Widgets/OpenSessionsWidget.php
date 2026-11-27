<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\User;
use App\Services\Training\AnnouncementService;

/** Sessions L&D has announced to this person and that are still open, with the button to show interest. Hidden when there are none. */
class OpenSessionsWidget implements HomeWidget
{
    public function key(): string
    {
        return 'open_sessions';
    }

    public function data(User $user): ?array
    {
        $rows = app(AnnouncementService::class)->openFor($user, (int) config('home.open_sessions_count', 4));

        return $rows->isEmpty() ? null : ['items' => $rows->all()];
    }
}
