<?php

namespace App\Console\Commands;

use App\Mail\CourseReminder;
use App\Models\Course;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class SendCourseReminders extends Command
{
    protected $signature = 'lms:send-reminders
                            {course?* : Course ids to remind about (default: see --upcoming)}
                            {--upcoming : Every published course whose estimated completion date has not passed yet}
                            {--dry-run : Only list who would be reminded}';

    protected $description = 'E-mail enrolled employees who have not finished a (mandatory) course';

    public function handle(): int
    {
        $courses = Course::query()
            ->where('status', 1)
            ->when($this->argument('course'), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($this->option('upcoming'), fn ($q) => $q->whereNotNull('est_completion_date')->where('est_completion_date', '>=', now()))
            ->get();

        if ($courses->isEmpty()) {
            $this->warn('No matching courses.');

            return self::SUCCESS;
        }

        $sent = [];
        $throttle = (int) config('lms.reminder.throttle_seconds');

        foreach ($courses as $course) {
            // Enrolled students whose recorded progress is below 100%.
            $users = User::query()
                ->where('active_status', User::STATUS_ACTIVE)
                ->whereHas('enrolls', fn ($q) => $q->where('courses.id', $course->id))
                ->get()
                ->filter(fn (User $user) => $course->completed_percent($user) < 100);

            foreach ($users as $user) {
                $this->line("{$course->title}: {$user->email}");

                if (! $this->option('dry-run')) {
                    Mail::to($user)->queue(new CourseReminder($user, $course));
                    $throttle && sleep($throttle);
                }
                $sent[] = $user->email;
            }
        }

        $this->info(count($sent).' reminder(s) '.($this->option('dry-run') ? 'would be sent.' : 'queued.'));
        $this->notifyTelegram($sent);

        return self::SUCCESS;
    }

    /** Optional summary to the Telegram relay configured in LMS_TELEGRAM_URL. */
    private function notifyTelegram(array $emails): void
    {
        $url = config('lms.reminder.telegram_url');

        if (! $url || ! $emails || $this->option('dry-run')) {
            return;
        }

        Http::asForm()->timeout(10)->post($url, [
            'chat_id' => config('lms.reminder.telegram_chat_id'),
            'msg' => 'Course reminders queued for: '.implode(', ', $emails),
        ]);
    }
}
