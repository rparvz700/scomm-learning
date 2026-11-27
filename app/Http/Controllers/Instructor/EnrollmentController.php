<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentDecision;
use App\Models\Enroll;
use App\Support\TableSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Approve or reject self-enrolment requests for courses that require approval. */
class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $pending = TableSearch::paginate(
            Enroll::query()->where('status', 'pending')->with(['course:id,title,slug', 'student:id,name,email,emp_id,company_name'])->orderBy('enrolled_at'),
            $request, ['student.name', 'student.email', 'student.emp_id', 'course.title'],
        );

        return view(theme('dashboard.enrollments'), ['title' => __t('enrollment_requests'), 'pending' => $pending]);
    }

    public function decide(Request $request, int $id): RedirectResponse
    {
        $request->validate(['decision' => ['required', 'in:approve,reject']]);

        $enroll = Enroll::with(['course', 'student'])->where('status', 'pending')->findOrFail($id);   // access: route middleware (enrollments.approve)

        if ($request->decision === 'approve') {
            $enroll->update(['status' => 'success', 'enrolled_at' => now()]);
            $enroll->student->exists && $enroll->student->enroll_sync();
        } else {
            $enroll->delete();
        }

        if ($enroll->student->exists) {
            Mail::to($enroll->student)->queue(new EnrollmentDecision($enroll->student, $enroll->course, $request->decision === 'approve'));
        }

        return back()->with('success', __t($request->decision === 'approve' ? 'enrollment_approved' : 'enrollment_rejected'));
    }
}
