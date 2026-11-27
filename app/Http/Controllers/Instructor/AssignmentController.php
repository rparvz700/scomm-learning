<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Support\TableSearch;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Instructors reviewing assignment submissions. */
class AssignmentController extends Controller
{
    use ResolvesOwnedRecords;

    public function index(Request $request)
    {
        $courses = TableSearch::paginate(Auth::user()->courses()->has('assignments')->with('media')->withCount(['assignment_submissions', 'assignment_submissions_waiting']), $request, ['courses.title']);

        return view(theme('dashboard.assignments.index'), ['title' => __t('assignments'), 'courses' => $courses]);
    }

    public function assignmentsByCourse(Request $request, int $course_id)
    {
        $course = $this->manageableCourse($course_id);
        $assignments = TableSearch::paginate($course->assignments()->with('submissions'), $request, ['title']);

        return view(theme('dashboard.assignments.assignments'), ['title' => __t('assignments'), 'course' => $course, 'assignments' => $assignments]);
    }

    public function submissions(Request $request, int $assignment_id)
    {
        $assignment = $this->manageableContent($assignment_id, 'assignment');
        $submissions = TableSearch::paginate($assignment->submissions()->with('student'), $request, ['student.name', 'student.email']);

        return view(theme('dashboard.assignments.submissions'), ['title' => __t('assignment_submissions'), 'assignment' => $assignment, 'submissions' => $submissions]);
    }

    public function submission(int $submission_id)
    {
        $submission = $this->manageableSubmission($submission_id);

        return view(theme('dashboard.assignments.submission'), ['title' => __t('submission'), 'submission' => $submission]);
    }

    public function evaluation(Request $request, int $submission_id): RedirectResponse
    {
        $submission = $this->manageableSubmission($submission_id);
        $max = (float) Content::find($submission->assignment_id)?->option('total_number');

        $request->validate(['give_numbers' => ['required', 'numeric', 'min:0', 'max:'.$max]]);

        $submission->update([
            'instructor_id' => Auth::id(),
            'earned_numbers' => $request->give_numbers,
            'instructors_note' => clean_html($request->evaluation_notes),
            'is_evaluated' => 1,
            'evaluated_at' => Carbon::now(),
        ]);

        return redirect()->back();
    }
}
