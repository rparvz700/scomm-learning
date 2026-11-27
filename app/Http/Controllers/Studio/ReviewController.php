<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\Courses\CourseReviewService;
use App\Services\Courses\ReadinessChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** L&D approval queue: courses waiting for publication (status 2). */
class ReviewController extends Controller
{
    public function index(ReadinessChecker $readiness)
    {
        $courses = Course::where('status', 2)->orderBy('updated_at')->get();
        $authors = User::whereIn('id', $courses->pluck('user_id'))->pluck('name', 'id');
        $findings = $courses->mapWithKeys(fn (Course $c) => [$c->id => $readiness->check($c)]);

        return view('themes.summit.studio.reviews', compact('courses', 'authors', 'findings'));
    }

    public function approve(int $course_id, CourseReviewService $service): RedirectResponse
    {
        $service->approve(Course::where('status', 2)->findOrFail($course_id), auth()->user());

        return back()->with('success', __('ui.studio.approved'));
    }

    public function reject(Request $request, int $course_id, CourseReviewService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $service->reject(Course::where('status', 2)->findOrFail($course_id), auth()->user(), $data['reason']);

        return back()->with('success', __('ui.studio.sent_back'));
    }
}
