<?php

namespace App\Services;

use App\Events\LearningActivityCompleted;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\User;
use Carbon\Carbon;

/** A learning path is done when every course in it is done; its progress is the average of its courses. */
class PathProgress
{
    /** Re-compute every path record that contains the given course item (called after a course record changes). */
    public function refreshForCourseItem(User $user, LearningItem $courseItem): void
    {
        $pathIds = LearningPathCourse::where('learning_item_id', $courseItem->id)->pluck('learning_path_id');

        foreach (LearningPath::whereIn('id', $pathIds)->get() as $path) {
            $this->refresh($user, $path);
        }
    }

    public function refresh(User $user, LearningPath $path): ?LearningRecord
    {
        $item = $path->item();
        $steps = $path->steps();

        // Only people the path was assigned to (or who started one of its courses on their own and already have a record) get a path record.
        $existing = $item ? LearningRecord::where('user_id', $user->id)->where('learning_item_id', $item->id)->first() : null;
        if (! $item || $steps->isEmpty() || ! $existing) {
            return null;
        }

        $records = LearningRecord::where('user_id', $user->id)->whereIn('learning_item_id', $steps->pluck('learning_item_id'))->get()->keyBy('learning_item_id');
        $progress = (int) floor($steps->sum(fn ($s) => (int) ($records[$s->learning_item_id]->progress ?? 0)) / $steps->count());
        $allDone = $steps->every(fn ($s) => ($records[$s->learning_item_id]->status ?? null) === LearningRecord::COMPLETED);

        $wasCompleted = $existing->status === LearningRecord::COMPLETED;
        $existing->progress = $allDone ? 100 : $progress;
        $existing->status = $allDone ? LearningRecord::COMPLETED : ($progress > 0 ? LearningRecord::IN_PROGRESS : LearningRecord::NOT_STARTED);
        $existing->completed_at = $allDone ? ($existing->completed_at ?? Carbon::now()) : null;
        $existing->started_at ??= $progress > 0 ? Carbon::now() : null;
        $existing->save();

        if ($allDone && ! $wasCompleted) {
            LearningActivityCompleted::dispatch($existing);
        }

        return $existing;
    }
}
