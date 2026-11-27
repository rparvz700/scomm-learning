<?php

namespace App\Services;

use App\Mail\EnrolledInCourse;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CourseEnrollmentService
{
    /**
     * Enrol existing users (matched by e-mail) in a course and e-mail each of them.
     * Users who already have an enrolment for the course are skipped.
     *
     * @param  array<string>  $emails
     * @return int number of users newly enrolled
     */
    public function enrollByEmail(Course $course, array $emails): int
    {
        $users = User::whereIn('email', array_map('strtolower', $emails))
            ->whereNotIn('id', Enroll::where('course_id', $course->id)->pluck('user_id'))
            ->get();

        if ($users->isEmpty()) {
            return 0;
        }

        $now = Carbon::now();

        DB::transaction(function () use ($users, $course, $now) {
            Enroll::insert($users->map(fn (User $user) => [
                'user_id' => $user->id,
                'course_id' => $course->id,
                'status' => 'success',
                'enrolled_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });

        foreach ($users as $user) {
            $user->enroll_sync();
            Mail::to($user)->queue(new EnrolledInCourse($user, $course));
        }

        return $users->count();
    }

    /** Enrol a user straight away (HR integration, admin tools). Returns false if already enrolled. */
    public function enroll(User $user, Course $course): bool
    {
        if ($user->isEnrolled($course->id)) {
            return false;
        }

        $user->enrolls()->attach($course->id, ['status' => 'success', 'enrolled_at' => Carbon::now()]);
        $user->enroll_sync();

        return true;
    }
}
