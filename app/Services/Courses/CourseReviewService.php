<?php

namespace App\Services\Courses;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\User;
use App\Notifications\LearningNotice;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Submit for review → approve or send back with a reason. Status codes: 0 draft, 1 published, 2 pending approval. */
class CourseReviewService
{
    public function __construct(private readonly CourseVersions $versions) {}

    /** Called when an author who may not publish directly asks for publication. */
    public function submitted(Course $course, User $by): void
    {
        CourseReview::create(['course_id' => $course->id, 'user_id' => $by->id, 'decision' => 'submitted']);
        $this->versions->snapshot($course, $by, 'Submitted for review');

        foreach ($this->approvers()->where('id', '!=', $by->id) as $approver) {
            $approver->notify(new LearningNotice('review_requested', (string) $course->title, route('learning.reviews')));
        }
    }

    public function approve(Course $course, User $by): void
    {
        $course->forceFill(['status' => 1, 'published_at' => $course->published_at ?? Carbon::now()])->save();
        CourseReview::create(['course_id' => $course->id, 'user_id' => $by->id, 'decision' => 'approved']);
        $this->notifyOwner($course, 'approved', route('course', $course->slug));
    }

    public function reject(Course $course, User $by, string $reason): void
    {
        $course->forceFill(['status' => 0])->save();
        CourseReview::create(['course_id' => $course->id, 'user_id' => $by->id, 'decision' => 'rejected', 'reason' => $reason]);
        $this->notifyOwner($course, 'rejected', route('edit_course_information', $course->id), $reason);
    }

    /** @return Collection<int, User> everyone who may approve (L&D admins and admins) */
    public function approvers()
    {
        $ids = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereIn('roles.name', ['lnd_admin', 'admin'])->where('model_has_roles.model_type', User::class)->pluck('model_id');

        return User::whereIn('id', $ids)->where('active_status', User::STATUS_ACTIVE)->get();
    }

    private function notifyOwner(Course $course, string $kind, string $url, ?string $note = null): void
    {
        $owner = User::find($course->user_id);
        $owner?->notify(new LearningNotice($kind, (string) $course->title, $url, null, $note));
    }
}
