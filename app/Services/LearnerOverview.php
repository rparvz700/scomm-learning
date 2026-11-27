<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\LectureProgress;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\Achievements\AchievementService;
use App\Services\Achievements\Catalogue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Everything the My learning overview shows, in a few queries: counts, today, next up, paths, achievements, the year. Read only (apart from marking new badges as seen). */
class LearnerOverview
{
    public function __construct(private readonly LearnerFeed $feed, private readonly AchievementService $achievements) {}

    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        $this->achievements->syncIfStale($user);

        return Cache::remember('learner-overview:'.$user->id, 60, fn () => $this->build($user));
    }

    /** @return array<string, mixed> */
    private function build(User $user): array
    {
        $counts = $this->feed->counts($user);
        $stats = $this->achievements->stats($user);
        $points = $this->achievements->total($user->id);
        $earned = UserBadge::where('user_id', $user->id)->get()->keyBy('badge_key');
        $paths = $this->paths($user);

        $badges = [];
        foreach (Catalogue::BADGES as $key => [$group, $icon, $stat, $target]) {
            $current = (int) ($stats[$stat] ?? 0);
            $badges[$key] = ['key' => $key, 'group' => $group, 'icon' => $icon, 'target' => $target, 'current' => min($current, $target), 'earned' => $earned->has($key), 'awarded_at' => $earned->get($key)?->awarded_at, 'new' => $earned->has($key) && $earned->get($key)->seen_at === null];
        }

        return [
            'achievements' => $user->show_achievements !== false,
            'level' => Catalogue::level($points),
            'streak' => ['current' => $stats['streak_current'], 'longest' => $stats['streak_longest']],
            'counts' => [
                'in_progress' => $counts['in_progress'], 'completed' => $counts['completed'], 'overdue' => $counts['overdue'],
                'certificates' => $stats['certificates'], 'sessions_attended' => $stats['session_days'],
                'paths_done' => $paths->where('percent', 100)->count(), 'paths_total' => $paths->count(),
            ],
            'today' => ['sessions' => $this->sessionsToday($user), 'surveys' => $this->surveysClosing($user), 'due' => $this->dueSoon($user)],
            'next' => $this->next($user, $paths),
            'paths' => $paths->values()->all(),
            'badges' => $badges,
            'year' => $this->year($user),
        ];
    }

    /** Mark the badges the person has now seen (called after the overview was shown). */
    public function markSeen(User $user): void
    {
        $marked = UserBadge::where('user_id', $user->id)->whereNull('seen_at')->update(['seen_at' => now()]);
        $marked && Cache::forget('learner-overview:'.$user->id);
    }

    /** @return Collection<int, array{id: int, title: string, steps: int, done: int, percent: int}> */
    private function paths(User $user)
    {
        $records = LearningRecord::where('user_id', $user->id)->get()->keyBy('learning_item_id');
        $pathItems = LearningItem::where('type', LearningItem::TYPE_PATH)->whereIn('id', $records->keys())->get();
        $paths = LearningPath::whereIn('id', $pathItems->pluck('source_id'))->get()->keyBy('id');
        $steps = LearningPathCourse::whereIn('learning_path_id', $paths->keys())->get()->groupBy('learning_path_id');

        return $pathItems->map(function (LearningItem $item) use ($records, $paths, $steps) {
            $path = $paths->get($item->source_id);
            $mine = ($steps[$item->source_id] ?? collect());
            $done = $mine->filter(fn ($s) => $records->get($s->learning_item_id)?->status === LearningRecord::COMPLETED)->count();

            return $path ? ['id' => $path->id, 'title' => $path->title, 'steps' => $mine->count(), 'done' => $done, 'percent' => (int) $records[$item->id]->progress] : null;
        })->filter()->sortByDesc('percent')->values();
    }

    /** @return list<array{session: TrainingSession, time: string|null}> */
    private function sessionsToday(User $user): array
    {
        $today = now()->toDateString();
        $days = TrainingSessionDay::whereBetween('date', [$today.' 00:00:00', $today.' 23:59:59'])
            ->whereIn('session_id', TrainingParticipant::where('user_id', $user->id)->select('session_id'))->get();
        $sessions = TrainingSession::where('status', 'published')->whereIn('id', $days->pluck('session_id'))->get()->keyBy('id');

        return $days->filter(fn ($d) => $sessions->has($d->session_id))->map(fn ($d) => ['session' => $sessions[$d->session_id], 'time' => $d->starts_at ? substr($d->starts_at, 0, 5) : null])->values()->all();
    }

    /** Surveys of sessions I took part in that are open and close within a week. @return list<array{session: TrainingSession, days_left: int}> */
    private function surveysClosing(User $user): array
    {
        $sessions = TrainingSession::where('status', 'published')->whereBetween('survey_expiry', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->where(fn ($q) => $q->whereNull('survey_start')->orWhere('survey_start', '<=', now()->toDateString()))
            ->whereIn('id', TrainingParticipant::where('user_id', $user->id)->select('session_id'))->get();
        $done = TrainingSurveySubmission::where('user_id', $user->id)->where('audience', 'participant')->whereIn('session_id', $sessions->pluck('id'))->where('status', '!=', 'pending')->pluck('session_id')->flip();

        return $sessions->reject(fn ($s) => $done->has($s->id))->map(fn ($s) => ['session' => $s, 'days_left' => (int) now()->startOfDay()->diffInDays($s->survey_expiry->copy()->startOfDay(), false)])->values()->all();
    }

    /** @return list<array{title: string, href: string, overdue: bool, days_left: int|null}> */
    private function dueSoon(User $user): array
    {
        return $this->feed->due($user, 5)->filter(fn ($r) => $r->overdue || ($r->days_left !== null && $r->days_left <= 3))->take(3)
            ->map(fn ($r) => ['title' => (string) $r->item->title, 'href' => $r->course ? route('course', $r->course->slug) : route('enrolled_courses'), 'overdue' => (bool) $r->overdue, 'days_left' => $r->days_left])->values()->all();
    }

    /**
     * The one thing to do next (resume the course touched last) and up to two "almost there" nudges.
     *
     * @param  Collection<int, array{id: int, title: string, steps: int, done: int, percent: int}>  $paths
     * @return array{resume: array<string, mixed>|null, almost: list<array<string, mixed>>}
     */
    private function next(User $user, $paths): array
    {
        $inProgress = $this->feed->records($user, LearningRecord::IN_PROGRESS, 12)->filter(fn ($r) => $r->course !== null);   // courses only (paths have their own card)
        $record = $inProgress->first();
        $resume = null;
        $almost = [];
        $course = $record?->course;
        if ($record && $course) {
            $last = LectureProgress::where('user_id', $user->id)->where('course_id', $course->id)->orderByDesc('updated_at')->first();
            $lecture = $last ? Content::find($last->content_id) : null;
            $resume = ['title' => (string) $course->title, 'percent' => (int) $record->progress, 'href' => route('course', $course->slug), 'lecture' => $lecture?->title];
        }

        foreach ($inProgress as $r) {
            if ($r->course && (! $record || $r->id !== $record->id) && $r->progress >= 70 && count($almost) < 2) {
                $almost[] = ['title' => (string) $r->course->title, 'percent' => (int) $r->progress, 'href' => route('course', $r->course->slug), 'kind' => 'course'];
            }
        }
        foreach ($paths as $path) {
            if ($path['percent'] >= 70 && $path['percent'] < 100 && count($almost) < 2) {
                $almost[] = ['title' => $path['title'], 'percent' => $path['percent'], 'href' => route('paths.show', $path['id']), 'kind' => 'path'];
            }
        }

        return ['resume' => $resume, 'almost' => $almost];
    }

    /** Completions per month of this year. @return array<int, int> */
    private function year(User $user): array
    {
        $months = array_fill(1, 12, 0);
        foreach (LearningRecord::where('user_id', $user->id)->where('status', LearningRecord::COMPLETED)->whereYear('completed_at', now()->year)->pluck('completed_at') as $when) {
            $months[(int) $when->month]++;
        }

        return $months;
    }
}
