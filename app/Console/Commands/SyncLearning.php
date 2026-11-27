<?php

namespace App\Console\Commands;

use App\Models\Complete;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\User;
use App\Services\LearningRecorder;
use Illuminate\Console\Command;

/** Builds learning_items and learning_records from the existing courses, enrolments and completions (safe to re-run). */
class SyncLearning extends Command
{
    protected $signature = 'lms:sync-learning';

    protected $description = 'Backfill the learning registry and records from courses, enrolments and completions';

    public function handle(LearningRecorder $recorder): int
    {
        Course::query()->orderBy('id')->each(fn (Course $course) => LearningItem::forCourse($course));
        LearningPath::query()->each(fn (LearningPath $path) => $path->touchItem());
        $this->info('Items: '.LearningItem::count());

        $pairs = Enroll::where('status', 'success')->select('user_id', 'course_id')->distinct()->get()->toBase()
            ->merge(Complete::whereNotNull('completed_course_id')->select('user_id', 'completed_course_id as course_id')->distinct()->get()->toBase());

        $done = 0;
        foreach ($pairs->unique(fn ($p) => $p->user_id.'-'.$p->course_id) as $pair) {
            $user = User::find($pair->user_id);
            if ($user && $pair->course_id) {
                $recorder->refreshCourse($user, (int) $pair->course_id);
                $done++;
            }
        }

        $this->info("Records refreshed: {$done}");

        return self::SUCCESS;
    }
}
