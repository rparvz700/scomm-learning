<?php

namespace App\Policies;

use App\Models\Content;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /** Create / edit course content, view attempts and submissions: instructors of the course and admins. */
    public function manage(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->instructors->contains('id', $user->id);
    }

    /** Course page visibility: published courses for everyone logged in, drafts only for the course team. */
    public function view(User $user, Course $course): bool
    {
        return (int) $course->status === 1 || $this->manage($user, $course);
    }

    /**
     * Open a lecture / assignment / quiz of the course.
     *
     * Allowed for the course team, for enrolled students, for preview lectures and for
     * courses that do not require enrolment. Drip (scheduled) locks are checked separately
     * through Content::drip.
     */
    public function access(User $user, Course $course, ?Content $content = null): bool
    {
        if ($this->manage($user, $course)) {
            return true;
        }

        if ((int) $course->status !== 1) {
            return false;
        }

        if ($content && $content->item_type === 'lecture' && $content->is_preview) {
            return true;
        }

        if (! $course->require_enroll) {
            return true;
        }

        return (bool) $user->isEnrolled($course->id);
    }
}
