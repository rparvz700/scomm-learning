<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\LearningReminder;
use App\Models\User;
use App\Notifications\LearningNotice;
use Illuminate\Console\Command;

/** Personal "study time" reminders: run every hour; sends at most one per person and course per day, never for finished courses. */
class SendLearningReminders extends Command
{
    protected $signature = 'lms:learning-reminders';

    protected $description = 'Send personal study reminders that are due this hour';

    public function handle(): int
    {
        $now = now();
        $sent = 0;

        foreach (LearningReminder::where(fn ($q) => $q->whereNull('last_sent_on')->orWhere('last_sent_on', '<', $now->toDateString()))->get() as $reminder) {
            if (! in_array($now->dayOfWeekIso, array_map('intval', (array) $reminder->days), true) || $reminder->at > $now->format('H:i')) {
                continue;
            }

            $course = Course::find($reminder->course_id);
            $user = User::find($reminder->user_id);
            $itemId = $course ? LearningItem::where('type', 'course')->where('source_id', $course->id)->value('id') : null;
            $done = $itemId && LearningRecord::where('user_id', $reminder->user_id)->where('learning_item_id', $itemId)->where('status', LearningRecord::COMPLETED)->exists();

            if ($course && $user && $user->active_status === User::STATUS_ACTIVE && ! $done) {
                $user->notify(new LearningNotice('study_reminder', (string) $course->title, route('course', $course->slug)));
                $sent++;
            }
            $reminder->forceFill(['last_sent_on' => $now->toDateString()])->save();
        }

        $this->info("Study reminders: {$sent}");

        return self::SUCCESS;
    }
}
