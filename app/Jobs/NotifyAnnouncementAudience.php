<?php

namespace App\Jobs;

use App\Models\Training\SessionAnnouncement;
use App\Services\Training\AnnouncementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells the people an announcement reaches (portal notice and e-mail). Kept out of the web request: publishing to the whole organisation
 * means over a thousand notices and letters. With QUEUE_CONNECTION=sync it still runs at once; with a real queue the button returns straight away.
 */
class NotifyAnnouncementAudience implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public function __construct(public int $announcementId) {}

    public function handle(AnnouncementService $service): void
    {
        $announcement = SessionAnnouncement::find($this->announcementId);
        if ($announcement && $announcement->status === 'open') {
            $service->notifyAudience($announcement);
        }
    }
}
