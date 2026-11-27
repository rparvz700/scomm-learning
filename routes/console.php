<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
| One cron / Windows Task Scheduler entry runs everything:
|     * * * * *  php artisan schedule:run
| Replaces the old lms_reminder.bat that called a public URL.
*/

// Remind employees about unfinished mandatory courses every Monday at 09:00 (only courses with a deadline).
Schedule::command('lms:send-reminders --upcoming')->weeklyOn(1, '09:00')->withoutOverlapping();

// Drop expired password reset tokens.
Schedule::command('auth:clear-resets')->daily();

// In-portal reminders for assignments (N days before the due date).
Schedule::command('lms:remind-assignments')->dailyAt('08:00')->withoutOverlapping();

// Scheduled publish/unpublish, "is this course still current?" reminders, recertification.
Schedule::command('lms:lifecycle')->dailyAt('06:00')->withoutOverlapping();

// Personal study-time reminders chosen by learners (course page, learning tools).
Schedule::command('lms:learning-reminders')->hourly();

// Nightly read-only sync from the HR database (only when HR_SYNC_ENABLED=true).
Schedule::command('hr:sync')->dailyAt('02:30')->withoutOverlapping()->when(fn () => config('hr.enabled'));

// Live training sessions: remind participants the day before.
Schedule::command('training:remind')->dailyAt('08:00')->withoutOverlapping();

// Learning-impact surveys: tell participants and managers when their survey window is open.
Schedule::command('training:survey-notify')->dailyAt('11:30')->withoutOverlapping();

// Points, badges and streaks: pick up what the live hooks did not (time-based badges, streak weeks).
Schedule::command('achievements:sync')->dailyAt('03:15')->withoutOverlapping();
