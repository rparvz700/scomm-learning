<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\Complete;
use App\Models\Course;
use App\Services\CertificateService;
use App\Services\LearnerFeed;
use App\Services\LearningRecorder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * PDF documents. Everything printed on them comes from the database (never from the
 * query string), and they can only be produced for work the user really completed.
 */
class CertificateController extends Controller
{
    /** Certificate of completion: requires 100% progress in a course the user is enrolled in. */
    public function certificate(int $course_id): Response
    {
        $course = Course::findOrFail($course_id);
        $user = Auth::user();

        abort_unless($user->isEnrolled($course->id), 403);
        abort_unless($course->completed_percent($user) >= 100, 403, __t('certificate_not_available'));

        $completedAt = Complete::where('user_id', $user->id)->where('completed_course_id', $course->id)->latest('completed_at')->value('completed_at');

        // Issued on completion (LearningActivityCompleted); older completions get theirs the first time they download.
        $record = app(LearningRecorder::class)->refreshCourse($user, $course);
        $certificate = $record ? app(CertificateService::class)->issueFor($record) : null;

        $pdf = Pdf::loadView('pdf.certificate', [
            'name' => $certificate->holder_name ?? $user->name,
            'course_title' => $certificate->title ?? $course->title,
            'date_compl' => ($certificate->issued_at ?? $completedAt ?? now())->format(date_time_format() ?: 'd/m/Y'),
            'code' => $certificate?->code,
            'verify_url' => $certificate?->verifyUrl(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('certificate-'.Str::slug($course->title).'.pdf');
    }

    /** Public page anyone (an auditor, a customer) can open with the code printed on the certificate. No sign-in needed. */
    public function verify(string $code)
    {
        $certificate = Certificate::where('code', strtoupper($code))->first();

        return response()->view('certificates.verify', ['certificate' => $certificate], $certificate ? 200 : 404);
    }

    /** Personal transcript: every completed item with its certificate code. */
    public function transcript()
    {
        // the on-screen transcript is a tab of My learning; only the PDF is generated here
        if (request('format') !== 'pdf') {
            return redirect()->route('enrolled_courses', ['tab' => 'transcript']);
        }

        $user = Auth::user();
        $records = app(LearnerFeed::class)->records($user, 'completed');
        $certificates = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->get()->keyBy('learning_item_id');

        return Pdf::loadView('pdf.transcript', compact('user', 'records', 'certificates'))->setPaper('a4', 'portrait')->download('transcript.pdf');
    }

    /** Acknowledgement slip for a finished quiz attempt (the attempt owner or the course team). */
    public function acknowledgement(int $attempt_id): Response
    {
        $attempt = Attempt::with('user')->where('status', 'finished')->findOrFail($attempt_id);

        abort_unless(
            $attempt->user_id === Auth::id() || Gate::allows('manage', Course::findOrFail($attempt->course_id)),
            403,
        );

        $pdf = Pdf::loadView('pdf.acknowledgement', [
            'name' => $attempt->user->name,
            'employee_id' => $attempt->user->emp_id,
            'date_acknowledged' => ($attempt->ended_at ?? now())->format(date_time_format() ?: 'd/m/Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('acknowledgement.pdf');
    }
}
