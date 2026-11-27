<?php

namespace App\Listeners;

use App\Events\LearningActivityCompleted;
use App\Services\Achievements\AchievementService;

/** A completion may earn points and badges. */
class AwardAchievements
{
    public function handle(LearningActivityCompleted $event): void
    {
        app(AchievementService::class)->touch((int) $event->record->user_id);
    }
}
