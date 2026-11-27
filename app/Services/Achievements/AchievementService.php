<?php

namespace App\Services\Achievements;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Models\UserBadge;
use App\Notifications\LearningNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Works out what a person has earned from what they have done: points (a ledger, one row per event, never twice), badges and the streak.
 * Everything is derived from existing records (learning records, attendance, surveys, quizzes, lecture progress), so running it again changes nothing
 * that is already there, and a backfill gives people their history with the original dates.
 */
class AchievementService
{
    /** Run for one person and never let a problem here break the thing they were doing. */
    public function touch(int $userId): void
    {
        try {
            $user = User::find($userId);
            $user && $this->sync($user);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Sync at most every ten minutes (used when a page is opened). */
    public function syncIfStale(User $user): void
    {
        Cache::remember('achievements-sync:'.$user->id, 600, function () use ($user) {
            $this->sync($user);

            return true;
        });
    }

    /**
     * @return array{points: int, new_badges: list<string>, level_up: string|null, stats: array<string, int>, streak: array{current: int, longest: int}}
     */
    public function sync(User $user, bool $notify = true): array
    {
        $before = $this->total($user->id);
        $established = $before > 0 || UserBadge::where('user_id', $user->id)->exists();   // the first run for a person is a backfill: no notices
        $stats = $this->collect($user);

        $this->awardPoints($user->id, $stats['_points']);
        $after = $this->total($user->id);
        $newBadges = $this->awardBadges($user, $stats);

        $levelUp = null;
        if (Catalogue::level($after)['key'] !== Catalogue::level($before)['key'] && $after > $before) {
            $levelUp = Catalogue::level($after)['key'];
        }
        if ($notify && $established && $user->show_achievements !== false) {
            foreach ($newBadges as $badge) {
                $user->notify(new LearningNotice('badge_earned', $badge, route('enrolled_courses')));
            }
            $levelUp && $user->notify(new LearningNotice('level_up', $levelUp, route('enrolled_courses')));
        }
        Cache::forget('learner-overview:'.$user->id);

        unset($stats['_points'], $stats['_weeks']);

        return ['points' => $after, 'new_badges' => $newBadges, 'level_up' => $levelUp, 'stats' => array_diff_key($stats, ['streak' => 1]), 'streak' => $stats['streak']];
    }

    public function total(int $userId): int
    {
        return (int) DB::table('learning_points')->where('user_id', $userId)->sum('points');
    }

    /** @return array<string, int> badge key => current value, for the progress display (also the stats the rules use) */
    public function stats(User $user): array
    {
        $stats = $this->collect($user);
        unset($stats['_points'], $stats['_weeks']);
        $stats['streak_current'] = $stats['streak']['current'];
        $stats['streak_longest'] = $stats['streak']['longest'];
        unset($stats['streak']);

        return $stats;
    }

    /** Everything the rules need, plus the point rows that should exist. @return array<string, mixed> */
    private function collect(User $user): array
    {
        $records = LearningRecord::where('user_id', $user->id)->get();
        $items = LearningItem::whereIn('id', $records->pluck('learning_item_id'))->get()->keyBy('id');
        $due = LearningAssignment::whereIn('id', $records->pluck('assignment_id')->filter())->pluck('due_at', 'id');

        $points = [];
        $stats = ['started' => 0, 'completed_courses' => 0, 'paths_completed' => 0, 'on_time' => 0];
        $activity = [];

        foreach ($records as $record) {
            $item = $items->get($record->learning_item_id);
            if (! $item) {
                continue;
            }
            if ($item->type === 'course' && $record->status !== LearningRecord::NOT_STARTED) {
                $stats['started']++;
            }
            if ($record->status !== LearningRecord::COMPLETED) {
                continue;
            }
            $when = $record->completed_at ?? $record->updated_at;
            $activity[] = $when;
            $kind = ['course' => 'course', 'path' => 'path', 'session' => 'session'][$item->type] ?? null;
            if ($kind) {
                $points[] = [$kind, (string) $item->id, Catalogue::POINTS[$kind], $when];
            }
            $item->type === 'course' && $stats['completed_courses']++;
            $item->type === 'path' && $stats['paths_completed']++;

            $dueAt = $record->assignment_id ? ($due[$record->assignment_id] ?? null) : null;
            if ($dueAt && $kind && $when->lte(Carbon::parse($dueAt)->endOfDay())) {
                $points[] = ['course_early', (string) $item->id, Catalogue::POINTS['course_early'], $when];
                $item->mandatory && $stats['on_time']++;
            }
        }

        $days = TrainingAttendance::where('user_id', $user->id)->get(['session_day_id', 'marked_at', 'created_at']);
        foreach ($days as $day) {
            $when = $day->marked_at ?? $day->created_at;
            $activity[] = $when;
            $points[] = ['session_day', (string) $day->session_day_id, Catalogue::POINTS['session_day'], $when];
        }
        $stats['session_days'] = $days->count();

        $surveys = TrainingSurveySubmission::where('user_id', $user->id)->where('status', TrainingSurveySubmission::SUBMITTED)->get(['id', 'submitted_at', 'created_at']);
        foreach ($surveys as $survey) {
            $when = $survey->submitted_at ?? $survey->created_at;
            $activity[] = $when;
            $points[] = ['survey', (string) $survey->id, Catalogue::POINTS['survey'], $when];
        }
        $stats['surveys_sent'] = $surveys->count();

        $attempts = Attempt::where('user_id', $user->id)->get(['quiz_id', 'passed', 'earned_percent', 'created_at']);
        foreach ($attempts as $attempt) {
            $activity[] = $attempt->created_at;
        }
        foreach ($attempts->where('passed', 1)->groupBy('quiz_id') as $quizId => $passed) {
            $points[] = ['quiz', (string) $quizId, Catalogue::POINTS['quiz'], $passed->min('created_at')];
        }
        $stats['quiz_best'] = (int) $attempts->max('earned_percent');
        $stats['certificates'] = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->count();

        foreach (DB::table('lecture_progress')->where('user_id', $user->id)->pluck('updated_at') as $stamp) {
            $stamp && $activity[] = Carbon::parse($stamp);
        }

        $weeks = collect($activity)->filter()->map(fn ($d) => Carbon::parse($d)->startOfWeek()->toDateString())->unique()->values()->all();
        $streak = Streak::compute($weeks);
        foreach ($streak['runs'] as $run) {
            foreach (array_slice($run, 1) as $week) {
                $points[] = ['streak_week', $week, Catalogue::POINTS['streak_week'], Carbon::parse($week)->endOfWeek()];
            }
        }
        $stats['streak_longest'] = $streak['longest'];
        $stats['streak'] = ['current' => $streak['current'], 'longest' => $streak['longest']];
        $stats['_points'] = $points;
        $stats['_weeks'] = $weeks;

        return $stats;
    }

    /** @param list<array{0: string, 1: string, 2: int, 3: mixed}> $rows */
    private function awardPoints(int $userId, array $rows): void
    {
        $insert = [];
        foreach ($rows as [$source, $sourceId, $points, $when]) {
            $insert[] = ['user_id' => $userId, 'source' => $source, 'source_id' => $sourceId, 'points' => $points, 'awarded_at' => $when, 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($insert, 200) as $chunk) {
            DB::table('learning_points')->insertOrIgnore($chunk);
        }
    }

    /** @param array<string, mixed> $stats @return list<string> the badges earned just now */
    private function awardBadges(User $user, array $stats): array
    {
        $have = UserBadge::where('user_id', $user->id)->pluck('badge_key')->flip();
        $new = [];
        foreach (Catalogue::BADGES as $key => [, , $stat, $target]) {
            if (! $have->has($key) && (int) ($stats[$stat] ?? 0) >= $target) {
                UserBadge::create(['user_id' => $user->id, 'badge_key' => $key, 'awarded_at' => now()]);
                $new[] = $key;
            }
        }

        return $new;
    }
}
