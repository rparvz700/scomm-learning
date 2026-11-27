<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Designation;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Who has (not) done what: completion and overdue figures per assigned item, and per person. Read only.
 * $userIds limits everything to a set of people (a manager's team, one company, one department).
 */
class ComplianceReport
{
    /**
     * One row per item that has assignments (or is flagged mandatory).
     *
     * @param  list<int>|null  $userIds
     * @return Collection<int, array{item: LearningItem, assigned: int, completed: int, in_progress: int, not_started: int, overdue: int, percent: int}>
     */
    public function summary(?array $userIds = null): Collection
    {
        $itemIds = LearningAssignment::query()->distinct()->pluck('learning_item_id')
            ->merge(LearningItem::where('mandatory', true)->pluck('id'))->unique();

        $dueByAssignment = LearningAssignment::whereIn('learning_item_id', $itemIds)->whereNotNull('due_at')->pluck('due_at', 'id');

        return LearningItem::whereIn('id', $itemIds)->orderBy('title')->get()->map(function (LearningItem $item) use ($userIds, $dueByAssignment) {
            $records = LearningRecord::where('learning_item_id', $item->id)
                ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds ?: [0]))
                ->get(['status', 'assignment_id']);

            $overdue = $records->filter(fn ($r) => $r->status !== LearningRecord::COMPLETED && $this->isLate($dueByAssignment[$r->assignment_id] ?? null))->count();
            $completed = $records->where('status', LearningRecord::COMPLETED)->count();

            return [
                'item' => $item,
                'assigned' => $records->count(),
                'completed' => $completed,
                'in_progress' => $records->where('status', LearningRecord::IN_PROGRESS)->count(),
                'not_started' => $records->where('status', LearningRecord::NOT_STARTED)->count(),
                'overdue' => $overdue,
                'percent' => $records->count() ? (int) floor($completed * 100 / $records->count()) : 0,
            ];
        });
    }

    /**
     * Per-person rows for one item (the CSV export and drill-down).
     *
     * @param  list<int>|null  $userIds
     * @return Collection<int, mixed>
     */
    public function people(LearningItem $item, ?array $userIds = null): Collection
    {
        $records = LearningRecord::where('learning_item_id', $item->id)
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds ?: [0]))->get();
        $users = User::whereIn('id', $records->pluck('user_id'))->get()->keyBy('id');
        $departments = Department::pluck('name', 'id');
        $designations = Designation::pluck('name', 'id');
        $due = LearningAssignment::whereIn('id', $records->pluck('assignment_id'))->pluck('due_at', 'id');

        return $records->map(function (LearningRecord $record) use ($users, $due, $departments, $designations) {
            $user = $users->get($record->user_id);
            $dueAt = $due[$record->assignment_id] ?? null;

            return [
                'employee_id' => $user?->emp_id,
                'name' => $user ? $user->name : 'Deleted user',
                'email' => $user?->email,
                'company' => $user?->company_name,
                'department' => $user ? ($departments[$user->getAttribute('department_id')] ?? null) : null,
                'designation' => $user ? ($designations[$user->getAttribute('designation_id')] ?? null) : null,
                'status' => $record->status,
                'progress' => (int) $record->progress,
                'due' => $dueAt ? Carbon::parse($dueAt)->toDateString() : null,
                'overdue' => $record->status !== LearningRecord::COMPLETED && $this->isLate($dueAt) ? 1 : 0,
                'completed_at' => $record->completed_at ? Carbon::parse($record->completed_at)->toDateString() : null,
            ];
        })->sortBy('name')->values();
    }

    /**
     * Ids of the people a viewer may report on: everyone for reports.view holders without a team, otherwise direct reports.
     *
     * @return list<int>|null null = everyone
     */
    public function scopeFor(User $viewer): ?array
    {
        if ($viewer->isAdmin() || $viewer->can('assignments.manage')) {
            return null;
        }

        return User::where('manager_id', $viewer->id)->pluck('id')->all();
    }

    private function isLate(mixed $due): bool
    {
        return $due && Carbon::parse($due)->endOfDay()->isPast();
    }
}
