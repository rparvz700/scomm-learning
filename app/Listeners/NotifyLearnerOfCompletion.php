<?php

namespace App\Listeners;

use App\Events\LearningActivityCompleted;
use App\Models\LearningItem;
use App\Models\User;
use App\Notifications\LearningNotice;

class NotifyLearnerOfCompletion
{
    public function handle(LearningActivityCompleted $event): void
    {
        $record = $event->record;
        $user = User::find($record->user_id);
        $item = LearningItem::find($record->learning_item_id);

        if (! $user || ! $item) {
            return;
        }

        $user->notify(new LearningNotice('completed', $item->title, $item->type === 'course' ? route('enrolled_courses', ['tab' => 'certificates']) : null));
    }
}
