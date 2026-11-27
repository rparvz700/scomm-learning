<?php

namespace App\Services;

use App\Models\Course;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\User;
use App\Notifications\LearningNotice;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * One engine for "this person / company / department must do this": mandatory courses now, session invitations and survey
 * requests later. Creating an assignment gives every target person a record and, for courses, an enrolment.
 */
class AssignmentService
{
    public const TARGETS = ['user', 'company', 'department', 'designation'];

    public function __construct(private readonly CourseEnrollmentService $enrollments) {}

    /**
     * @param  list<int>  $reminderDays  days before the due date a reminder goes out
     */
    public function assign(LearningItem $item, string $targetType, string $targetId, ?CarbonInterface $dueAt = null, array $reminderDays = [7, 1], ?User $by = null, bool $mandatory = true, bool $notify = true): LearningAssignment
    {
        $users = $this->resolveUsers($targetType, $targetId);

        $assignment = LearningAssignment::create([
            'learning_item_id' => $item->id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'due_at' => $dueAt,
            'reminder_days' => $reminderDays,
            'assigned_by' => $by?->id,
        ]);

        if ($mandatory && ! $item->mandatory) {
            $item->forceFill(['mandatory' => true])->save();
        }

        $course = $item->type === LearningItem::TYPE_COURSE ? Course::find($item->source_id) : null;

        $pathCourses = $item->type === LearningItem::TYPE_PATH
            ? LearningPathCourse::where('learning_path_id', $item->source_id)->orderBy('position')->get()
            : collect();

        foreach ($users as $user) {
            foreach ($pathCourses as $step) {
                $stepItem = LearningItem::find($step->learning_item_id);
                $stepCourse = $stepItem ? Course::find($stepItem->source_id) : null;
                if ($stepCourse) {
                    $this->enrollments->enroll($user, $stepCourse);
                    LearningRecord::firstOrCreate(['user_id' => $user->id, 'learning_item_id' => $stepItem->id], ['assignment_id' => $assignment->id]);
                }
            }

            if ($course) {
                $this->enrollments->enroll($user, $course);
            }

            $notify && $user->notify(new LearningNotice('assigned', $item->title, $course ? route('course', $course->slug) : null, $dueAt?->toDateString()));

            LearningRecord::firstOrCreate(
                ['user_id' => $user->id, 'learning_item_id' => $item->id],
                ['assignment_id' => $assignment->id],
            )->forceFill(['assignment_id' => $assignment->id])->save();

            if ($pathCourses->isNotEmpty()) {
                $path = LearningPath::find($item->source_id);
                $path && app(PathProgress::class)->refresh($user, $path);
            }
        }

        return $assignment;
    }

    /**
     * Assign to people listed by e-mail (CSV import). Returns how many were assigned and which addresses are unknown.
     *
     * @param  list<string>  $emails
     * @param  list<int>  $reminderDays
     * @return array{assigned: int, unknown: list<string>}
     */
    public function assignByEmails(LearningItem $item, array $emails, ?CarbonInterface $dueAt = null, array $reminderDays = [7, 1], ?User $by = null): array
    {
        $emails = collect($emails)->map(fn ($e) => mb_strtolower(trim((string) $e)))->filter()->unique()->values();
        $users = User::whereIn('email', $emails)->get();
        $known = $users->pluck('email')->map(fn ($e) => mb_strtolower($e));

        foreach ($users as $user) {
            $this->assign($item, 'user', (string) $user->id, $dueAt, $reminderDays, $by);
        }

        return ['assigned' => $users->count(), 'unknown' => $emails->diff($known)->values()->all()];
    }

    /** @return Collection<int, User> */
    public function resolveUsers(string $targetType, string $targetId): Collection
    {
        return match ($targetType) {
            'user' => User::whereKey($targetId)->get(),
            'company' => User::where('company_name', $targetId)->where('active_status', User::STATUS_ACTIVE)->get(),
            'department' => User::where('department_id', $targetId)->where('active_status', User::STATUS_ACTIVE)->get(),
            'designation' => User::where('designation_id', $targetId)->where('active_status', User::STATUS_ACTIVE)->get(),
            default => throw new InvalidArgumentException("Unknown assignment target [$targetType]"),
        };
    }
}
