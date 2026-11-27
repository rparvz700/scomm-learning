<?php

namespace App\Services;

use App\Models\Complete;
use App\Models\Course;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use App\Notifications\LearningNotice;
use Carbon\Carbon;

/** Things that happen to a course over time: scheduled publish / unpublish, "is this still current?" reminders and annual recertification. */
class CourseLifecycle
{
    /** @return array{published: int, unpublished: int} */
    public function publishScheduled(): array
    {
        $now = Carbon::now();
        $published = 0;
        $unpublished = 0;

        foreach (Course::whereNotNull('publish_at')->where('publish_at', '<=', $now)->get() as $course) {
            if (in_array((int) $course->status, [0, 4], true)) {
                $course->forceFill(['status' => 1, 'published_at' => $course->published_at ?? $now])->save();
                $this->tell($course, 'approved', route('course', $course->slug));
                $published++;
            }
            $course->forceFill(['publish_at' => null])->save();
        }

        foreach (Course::whereNotNull('unpublish_at')->where('unpublish_at', '<=', $now)->get() as $course) {
            if ((int) $course->status === 1) {
                $course->forceFill(['status' => 4])->save();
                $unpublished++;
            }
            $course->forceFill(['unpublish_at' => null])->save();
        }

        return ['published' => $published, 'unpublished' => $unpublished];
    }

    /** Remind owners of published courses whose review date has come (or that were not touched for a year). Re-arms for 30 days. */
    public function remindReviews(): int
    {
        $now = Carbon::now();
        $count = 0;

        $due = Course::where('status', 1)->where(fn ($q) => $q
            ->where(fn ($w) => $w->whereNotNull('review_due_at')->where('review_due_at', '<=', $now))
            ->orWhere(fn ($w) => $w->whereNull('review_due_at')->where('updated_at', '<=', $now->copy()->subYear())));

        foreach ($due->get() as $course) {
            $this->tell($course, 'review_due', route('studio.course', $course->id));
            $course->forceFill(['review_due_at' => $now->copy()->addDays(30)])->saveQuietly();
            $count++;
        }

        return $count;
    }

    /**
     * Annual (or any N-month) recertification: people who completed a course more than N months ago start it again, with a new
     * 30 day assignment. Their earlier certificate stays valid as a historical record.
     */
    public function recertify(bool $dryRun = false): int
    {
        $count = 0;

        foreach (LearningItem::where('type', LearningItem::TYPE_COURSE)->whereNotNull('recertify_months')->get() as $item) {
            $cutoff = Carbon::now()->subMonths((int) $item->recertify_months);
            $records = LearningRecord::where('learning_item_id', $item->id)->where('status', LearningRecord::COMPLETED)->where('completed_at', '<=', $cutoff)->get();

            foreach ($records as $record) {
                $user = User::find($record->user_id);
                if (! $user || $user->active_status !== User::STATUS_ACTIVE) {
                    continue;
                }
                $count++;
                if ($dryRun) {
                    continue;
                }

                Complete::where('user_id', $user->id)->where(fn ($q) => $q->where('course_id', $item->source_id)->orWhere('completed_course_id', $item->source_id))->delete();
                $due = Carbon::now()->addDays(30);
                $assignment = LearningAssignment::create(['learning_item_id' => $item->id, 'target_type' => 'user', 'target_id' => (string) $user->id, 'due_at' => $due, 'reminder_days' => [14, 7, 1]]);
                $record->forceFill(['status' => LearningRecord::NOT_STARTED, 'progress' => 0, 'completed_at' => null, 'started_at' => null, 'assignment_id' => $assignment->id])->save();
                $user->notify(new LearningNotice('recertify', $item->title, route('course', Course::find($item->source_id)->slug ?? ''), $due->toDateString()));
            }
        }

        return $count;
    }

    private function tell(Course $course, string $kind, string $url): void
    {
        User::find($course->user_id)?->notify(new LearningNotice($kind, (string) $course->title, $url));
    }
}
