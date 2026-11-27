<?php

namespace App\Console\Commands;

use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use App\Notifications\LearningNotice;
use Carbon\Carbon;
use Illuminate\Console\Command;

/** Sends an in-portal reminder to everyone who has not finished an assignment, N days before its due date (run daily). */
class RemindAssignments extends Command
{
    protected $signature = 'lms:remind-assignments {--dry-run : Only count who would be reminded}';

    protected $description = 'Send assignment due-date reminders';

    public function handle(): int
    {
        $sent = 0;
        $today = Carbon::today();

        $assignments = LearningAssignment::whereNotNull('due_at')->where('due_at', '>=', $today)->get();

        foreach ($assignments as $assignment) {
            $due = Carbon::parse($assignment->due_at)->startOfDay();

            if (! in_array((int) $today->diffInDays($due), array_map('intval', (array) $assignment->reminder_days), true)) {
                continue;
            }

            $item = LearningItem::find($assignment->learning_item_id);
            $pending = LearningRecord::where('assignment_id', $assignment->id)->where('status', '!=', LearningRecord::COMPLETED)->pluck('user_id');

            foreach (User::whereIn('id', $pending)->get() as $user) {
                $sent++;
                if ($item && ! $this->option('dry-run')) {
                    $user->notify(new LearningNotice('reminder', $item->title, null, $due->toDateString()));
                }
            }
        }

        $this->info("Reminders: {$sent}");

        return self::SUCCESS;
    }
}
