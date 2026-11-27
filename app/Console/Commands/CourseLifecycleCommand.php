<?php

namespace App\Console\Commands;

use App\Services\CourseLifecycle;
use Illuminate\Console\Command;

class CourseLifecycleCommand extends Command
{
    protected $signature = 'lms:lifecycle {--dry-run : Only count recertifications, change nothing}';

    protected $description = 'Scheduled publish/unpublish, review-due reminders and recertification (run daily)';

    public function handle(CourseLifecycle $lifecycle): int
    {
        if ($this->option('dry-run')) {
            $this->info('Would recertify: '.$lifecycle->recertify(true));

            return self::SUCCESS;
        }

        $r = $lifecycle->publishScheduled();
        $this->info("Published {$r['published']}, unpublished {$r['unpublished']}, review reminders ".$lifecycle->remindReviews().', recertified '.$lifecycle->recertify());

        return self::SUCCESS;
    }
}
