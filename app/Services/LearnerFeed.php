<?php

namespace App\Services;

use App\Models\Course;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Reads learning_records for the learner screens (home, My learning, transcript). Everything is scoped to one user. */
class LearnerFeed
{
    /**
     * Records with their item and, for courses, the course row. Status: in_progress | not_started | completed | null (all).
     *
     * @return Collection<int, LearningRecord>
     */
    public function records(User $user, ?string $status = null, ?int $limit = null): Collection
    {
        $records = LearningRecord::where('user_id', $user->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("case status when 'in_progress' then 0 when 'not_started' then 1 else 2 end")
            ->orderByDesc('updated_at')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get();

        return $this->withItems($records);
    }

    /**
     * Unfinished assigned work with a due date, soonest first. Each row has ->due_at, ->overdue and ->days_left.
     *
     * @return Collection<int, LearningRecord>
     */
    public function due(User $user, int $limit = 6): Collection
    {
        $records = LearningRecord::where('user_id', $user->id)
            ->whereNotNull('assignment_id')
            ->where('status', '!=', LearningRecord::COMPLETED)
            ->get();

        $assignments = LearningAssignment::whereIn('id', $records->pluck('assignment_id'))->get()->keyBy('id');

        return $this->withItems($records, false)
            ->map(function (LearningRecord $record) use ($assignments) {
                $raw = $assignments->get($record->assignment_id)?->due_at;
                $due = $raw ? Carbon::parse($raw) : null;
                $record->setAttribute('due_at', $due);
                $record->setAttribute('overdue', $due !== null && $due->copy()->endOfDay()->isPast());
                $record->setAttribute('days_left', $due ? (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false) : null);

                return $record;
            })
            ->sortBy(fn ($r) => $r->getAttribute('due_at') ? $r->getAttribute('due_at')->timestamp : PHP_INT_MAX)
            ->take($limit)
            ->values();
    }

    /**
     * Published courses the user is allowed to see and has not started, mandatory first, then most popular.
     *
     * @return Collection<int, Course>
     */
    public function recommended(User $user, int $limit = 8): Collection
    {
        $taken = LearningRecord::where('user_id', $user->id)->pluck('learning_item_id');
        $takenCourseIds = LearningItem::whereIn('id', $taken)->where('type', LearningItem::TYPE_COURSE)->pluck('source_id');
        $mandatory = LearningItem::where('mandatory', true)->where('type', LearningItem::TYPE_COURSE)->pluck('source_id');

        return Course::publish()
            ->whereIn('company', array_filter([$user->company_name, 'all']))
            ->whereNotIn('id', $takenCourseIds)
            ->when($mandatory->isNotEmpty(), fn ($q) => $q->orderByRaw('case when id in ('.$mandatory->map(fn ($id) => (int) $id)->implode(',').') then 0 else 1 end'))
            ->orderByDesc('rating_count')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /** @return array{in_progress: int, completed: int, not_started: int, overdue: int} */
    public function counts(User $user): array
    {
        $by = LearningRecord::where('user_id', $user->id)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'in_progress' => (int) ($by[LearningRecord::IN_PROGRESS] ?? 0),
            'completed' => (int) ($by[LearningRecord::COMPLETED] ?? 0),
            'not_started' => (int) ($by[LearningRecord::NOT_STARTED] ?? 0),
            'overdue' => $this->overdueCount($user),
        ];
    }

    /** Unfinished assigned work whose due date has passed (one query). */
    private function overdueCount(User $user): int
    {
        return LearningRecord::where('learning_records.user_id', $user->id)
            ->where('learning_records.status', '!=', LearningRecord::COMPLETED)
            ->join('learning_assignments', 'learning_assignments.id', '=', 'learning_records.assignment_id')
            ->whereNotNull('learning_assignments.due_at')
            ->where('learning_assignments.due_at', '<', now()->startOfDay())
            ->count();
    }

    /**
     * @param  Collection<int, LearningRecord>  $records
     * @return Collection<int, LearningRecord>
     */
    private function withItems(Collection $records, bool $withAuthor = true): Collection
    {
        $items = LearningItem::whereIn('id', $records->pluck('learning_item_id'))->get()->keyBy('id');
        $courses = Course::when($withAuthor, fn ($q) => $q->with('author'))->whereIn('id', $items->where('type', LearningItem::TYPE_COURSE)->pluck('source_id'))->get()->keyBy('id');

        return $records
            ->each(function (LearningRecord $record) use ($items, $courses) {
                $item = $items->get($record->learning_item_id);
                $record->setRelation('item', $item);
                $record->setAttribute('course', $item ? $courses->get($item->source_id) : null);
            })
            ->filter(fn (LearningRecord $r) => $r->item !== null)
            ->values();
    }
}
