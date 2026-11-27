<?php

namespace App\Services;

use App\Events\LearningActivityCompleted;
use App\Models\Complete;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use Carbon\Carbon;

/** Writes learning_records from what happens in the Courses module (enrolment, lesson progress, completion). */
class LearningRecorder
{
    /** Make sure each course the user is enrolled in has a record (called whenever enrolments change). */
    public function ensureForEnrolments(User $user, iterable $courseIds): void
    {
        foreach (Course::whereIn('id', collect($courseIds)->all())->get() as $course) {
            $this->refreshCourse($user, $course);
        }
    }

    /** Recompute the record of one user and course from the completion rows. Fires the event on the first completion. */
    public function refreshCourse(User $user, Course|int $course): ?LearningRecord
    {
        $course = $course instanceof Course ? $course : Course::find($course);

        if (! $course) {
            return null;
        }

        $item = LearningItem::forCourse($course);
        $record = LearningRecord::firstOrNew(['user_id' => $user->id, 'learning_item_id' => $item->id]);
        $wasCompleted = $record->status === LearningRecord::COMPLETED;

        $progress = $course->completed_percent($user);
        $completedAt = Complete::where('user_id', $user->id)->where('completed_course_id', $course->id)->latest('completed_at')->value('completed_at');

        if ($completedAt) {
            $record->status = LearningRecord::COMPLETED;
            $record->progress = 100;
            $record->completed_at = Carbon::parse($completedAt);
        } else {
            $record->status = $progress > 0 ? LearningRecord::IN_PROGRESS : LearningRecord::NOT_STARTED;
            $record->progress = $progress;
            $record->completed_at = null;
        }

        if ($progress > 0 || $completedAt) {
            $record->started_at ??= Carbon::now();
        }

        $record->save();
        app(PathProgress::class)->refreshForCourseItem($user, $item);

        if ($record->status === LearningRecord::COMPLETED && ! $wasCompleted) {
            LearningActivityCompleted::dispatch($record);
        }

        return $record;
    }
}
