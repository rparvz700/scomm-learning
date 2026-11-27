<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * HR system integration. Authenticated with a bearer token (config lms.api_token), see
 * App\Http\Middleware\AuthenticateApiToken.
 */
class EmployeeController extends Controller
{
    /**
     * Create a student for a new employee and enrol them in their company's default course.
     * The account gets a random password and must set its own on first sign in
     * (the employee can use "forgot password" to receive the link).
     */
    public function store(Request $request, CourseEnrollmentService $enrollments): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'hr_id' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female', 'other', 'Male', 'Female', 'Other'])],
            'company_name' => ['required', Rule::in(array_keys(config('lms.companies')))],
            'designation' => ['required', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        $user = DB::transaction(function () use ($data, $enrollments) {
            $user = new User([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'emp_id' => $data['hr_id'],
                'gender' => strtolower($data['gender']),
                'company_name' => $data['company_name'],
                'job_title' => $data['designation'],
                'phone' => $data['phone'],
            ]);
            $user->password = Str::password(24);
            $user->user_type = User::ROLE_STUDENT;
            $user->active_status = User::STATUS_ACTIVE;
            $user->first_login_success = false;
            $user->save();

            $courseId = config("lms.companies.{$data['company_name']}.default_course_id");
            if ($courseId && ($course = Course::find($courseId))) {
                $enrollments->enroll($user, $course);
            }

            return $user;
        });

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
        ], 201);
    }

    /** Send the employee a link to choose their password. */
    public function sendPasswordLink(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        return response()->json(['success' => true]);
    }
}
