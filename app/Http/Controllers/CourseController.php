<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Attachment;
use App\Models\Content;
use App\Models\Course;
use App\Models\Media;
use App\Models\Review;
use App\Services\CourseExtras;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Student facing course pages: course landing page, lectures, assignments, enrolment,
 * progress, reviews and attachment downloads. Course *management* lives in
 * App\Http\Controllers\Instructor\.
 */
class CourseController extends Controller
{
    public function view(Request $request, string $slug, CourseExtras $extras)
    {
        $course = Course::whereSlug($slug)
            ->with('sections', 'sections.items', 'sections.items.attachments', 'instructors')
            ->firstOrFail();

        $this->authorize('view', $course);

        $title = $course->title;
        $isEnrolled = Auth::user()->isEnrolled($course->id) ?: false;

        $extra = config('lms.theme') === 'summit' ? $extras->for($course, Auth::user(), $request->integer('stars') ?: null) : [];

        return view(theme('course'), compact('course', 'title', 'isEnrolled', 'extra'));
    }

    public function lectureView(Request $request, string $slug, int $lecture_id, CourseExtras $extras)
    {
        $course = Course::whereSlug($slug)->firstOrFail();
        $lecture = Content::where('course_id', $course->id)->where('item_type', 'lecture')->findOrFail($lecture_id);
        $title = $lecture->title;
        $user = Auth::user();

        $isEnrolled = $user->isEnrolled($course->id) ?: false;

        // Course team can always open scheduled (drip) lectures; everybody else must be allowed in and not locked out.
        $isOpen = Gate::allows('access', [$course, $lecture])
            && (! $lecture->drip->is_lock || Gate::allows('manage', $course));

        $extra = config('lms.theme') === 'summit' ? $extras->for($course, $user, $request->integer('stars') ?: null) : [];
        $course = $lecture->course;

        return view(theme('lecture'), compact('course', 'title', 'isEnrolled', 'lecture', 'isOpen', 'extra'));
    }

    public function assignmentView(string $slug, int $assignment_id)
    {
        $course = Course::whereSlug($slug)->firstOrFail();
        $this->authorize('view', $course);

        $assignment = Content::where('course_id', $course->id)->where('item_type', 'assignment')->findOrFail($assignment_id);
        $title = $assignment->title;
        $has_submission = $assignment->has_submission;
        $isEnrolled = Auth::user()->isEnrolled($course->id) ?: false;
        $course = $assignment->course;

        return view(theme('assignment'), compact('course', 'title', 'isEnrolled', 'assignment', 'has_submission'));
    }

    public function assignmentSubmitting(Request $request, string $slug, int $assignment_id): RedirectResponse
    {
        $user = Auth::user();
        $course = Course::whereSlug($slug)->firstOrFail();
        $assignment = Content::where('course_id', $course->id)->where('item_type', 'assignment')->findOrFail($assignment_id);

        $this->authorize('access', [$course, $assignment]);

        $request->validate([
            'assignment_text' => ['nullable', 'string'],
            'assignment_attachments' => ['nullable', 'array', 'max:'.(((int) $assignment->option('upload_attachment_limit')) > 0 ? (int) $assignment->option('upload_attachment_limit') : 10)],
            'assignment_attachments.*' => ['integer'],
        ]);

        $submission = $assignment->has_submission;

        if (! $submission) {
            // First step: the student starts the assignment.
            AssignmentSubmission::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'assignment_id' => $assignment->id,
                'status' => 'submitting',
            ]);

            return redirect()->back();
        }

        if ($submission->status === 'submitting') {
            $submission->update([
                'text_submission' => clean_html($request->assignment_text),
                'status' => 'submitted',
            ]);
            complete_content($assignment, $user);

            // Only files the student uploaded themselves can be attached.
            $mediaIds = Media::where('user_id', $user->id)
                ->whereIn('id', array_filter((array) $request->assignment_attachments))
                ->pluck('id');

            foreach ($mediaIds as $mediaId) {
                Attachment::create([
                    'assignment_submission_id' => $submission->id,
                    'user_id' => $user->id,
                    'media_id' => $mediaId,
                    'hash_id' => Str::lower(Str::random(40)),
                ]);
            }
        }

        return redirect()->back();
    }

    /** Files for an assignment submission: stored as the learner's own media, returned as ids to attach on submit. */
    public function assignmentUpload(Request $request, string $slug, int $assignment_id, MediaService $media): JsonResponse
    {
        $course = Course::whereSlug($slug)->firstOrFail();
        $assignment = Content::where('course_id', $course->id)->where('item_type', 'assignment')->findOrFail($assignment_id);
        $this->authorize('access', [$course, $assignment]);
        abort_unless($assignment->has_submission()->where('status', 'submitting')->exists(), 403);

        // the assignment's own limits (set by the instructor) apply on top of the site's: files per submission and megabytes per file
        $maxFiles = (int) $assignment->option('upload_attachment_limit');
        $sizeKb = (int) $assignment->option('upload_attachment_size_limit') > 0 ? min($media->maxSizeKb(), (int) $assignment->option('upload_attachment_size_limit') * 1024) : $media->maxSizeKb();
        $request->validate(['files' => ['required', 'array', 'max:'.($maxFiles > 0 ? $maxFiles : 10)], 'files.*' => ['file', 'max:'.$sizeKb]]);

        $saved = [];
        foreach ($request->file('files') as $file) {
            if ($reason = $media->rejectionReason($file)) {
                return response()->json(['message' => $reason], 422);
            }
            $item = $media->store($file, Auth::user());
            $saved[] = ['id' => $item->id, 'name' => $item->name ?: $item->slug_ext];
        }

        return response()->json(['files' => $saved]);
    }

    /** Self enrolment (internal portal: no purchase). Courses that need approval stay "pending". */
    public function enroll(Request $request): RedirectResponse
    {
        $request->validate(['course_id' => ['required', 'integer']]);

        $course = Course::findOrFail($request->course_id);
        $this->authorize('view', $course);

        $status = Auth::user()->enrollIn($course);

        $message = match ($status) {
            'success' => __t('enrolled_successfully'),
            'pending' => __t('enrollment_pending_approval'),
            default => null,
        };

        return redirect(route('course', $course->slug))
            ->with($message ? 'success' : 'error', $message ?? __t('already_enrolled'));
    }

    /** Mark a lecture/assignment/quiz complete and move on to the next item. */
    public function contentComplete(int $content_id): RedirectResponse
    {
        $content = Content::with('course')->findOrFail($content_id);
        $this->authorize('access', [$content->course, $content]);

        complete_content($content, Auth::user());

        $go_content = $content->getNextContent() ?: $content;

        return redirect(route('single_'.$go_content->item_type, [$go_content->course->slug, $go_content->id]));
    }

    public function complete(int $course_id): RedirectResponse
    {
        $course = Course::findOrFail($course_id);
        $user = Auth::user();

        abort_unless($user->isEnrolled($course->id), 403);

        $user->complete_course($course->id);

        return back();
    }

    public function attachmentDownload(string $hash): BinaryFileResponse
    {
        return $this->serveAttachment($hash, false);
    }

    /** Inline preview (PDF viewer in the lecture page). Same permissions as the download. */
    public function attachmentView(string $hash): BinaryFileResponse
    {
        return $this->serveAttachment($hash, true);
    }

    private function serveAttachment(string $hash, bool $inline): BinaryFileResponse
    {
        $attachment = Attachment::whereHashId($hash)->with('media')->firstOrFail();
        abort_unless($attachment->media, 404);

        $user = Auth::user();

        if ($attachment->assignment_submission_id) {
            // Submission files: the student who uploaded them and the course team.
            $submission = AssignmentSubmission::findOrFail($attachment->assignment_submission_id);
            abort_unless(
                $submission->user_id === $user->id || Gate::allows('manage', Course::findOrFail($submission->course_id)),
                403,
            );

            return $this->download($attachment->media, $inline);
        }

        $course = $attachment->course;
        abort_unless($course, 404);

        abort_unless(Gate::allows('access', [$course, $attachment->belongs_item]), 403);

        return $this->download($attachment->media, $inline);
    }

    public function writeReview(Request $request, ?int $course_id = null): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'rating_value' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:5000'],
        ]);

        $course = Course::findOrFail($course_id ?: ($data['course_id'] ?? null));
        $user = Auth::user();

        // Only enrolled students (or the course team testing it) can review.
        abort_unless($user->isEnrolled($course->id) || Gate::allows('manage', $course), 403);

        $review = Review::where('user_id', $user->id)->where('course_id', $course->id)->where('review_id', 0)->first() ?: Review::create(['user_id' => $user->id, 'course_id' => $course->id, 'review_id' => 0]);
        $review->save_and_sync([
            'review' => clean_html($data['review'] ?? null),
            'rating' => $data['rating_value'],
            'status' => 1,
        ]);

        return back();
    }

    private function download(Media $media, bool $inline = false): BinaryFileResponse
    {
        $service = app(MediaService::class);
        $path = $service->path($media);
        abort_unless($path, 404);

        return ($inline && $service->isInlineType($media))
            ? response()->file($path, ['Content-Type' => $media->mime_type, 'Cache-Control' => 'private, max-age=3600'])
            : response()->download($path, $media->name);
    }
}
