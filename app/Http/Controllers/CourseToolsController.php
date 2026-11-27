<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Models\Content;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\Enroll;
use App\Models\LearningReminder;
use App\Models\LectureBookmark;
use App\Models\Review;
use App\Models\User;
use App\Notifications\LearningNotice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Reviews (delete, instructor reply) and the learning tools of a course: announcements, study reminders, bookmarks. */
class CourseToolsController extends Controller
{
    use ResolvesOwnedRecords;

    /* ------------------------------------------------------------- reviews */

    public function deleteReview(int $review_id): RedirectResponse
    {
        $review = Review::where('review_id', 0)->findOrFail($review_id);
        $course = Course::findOrFail($review->course_id);
        abort_unless($review->user_id === Auth::id() || Gate::allows('manage', $course), 403);

        Review::where('review_id', $review->id)->delete();   // its replies go with it
        $review->delete();
        $this->syncRatings($course);

        return back();
    }

    /** One reply per review, written by the course team. */
    public function replyReview(Request $request, int $review_id): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:2000']]);
        $review = Review::where('review_id', 0)->findOrFail($review_id);
        $this->authorize('manage', Course::with('instructors')->findOrFail($review->course_id));

        Review::updateOrCreate(
            ['review_id' => $review->id, 'course_id' => $review->course_id],
            ['user_id' => Auth::id(), 'review' => clean_html($data['reply']), 'rating' => null, 'status' => 1],
        );

        return back();
    }

    private function syncRatings(Course $course): void
    {
        $rows = Review::where('course_id', $course->id)->where('review_id', 0)->get(['rating']);
        $count = $rows->count();
        $course->forceFill([
            'rating_count' => $count,
            'rating_value' => $count ? round($rows->avg('rating'), 2) : 0,
            'five_star_count' => $rows->where('rating', 5)->count(),
            'four_star_count' => $rows->where('rating', 4)->count(),
            'three_star_count' => $rows->where('rating', 3)->count(),
            'two_star_count' => $rows->where('rating', 2)->count(),
            'one_star_count' => $rows->where('rating', 1)->count(),
        ])->save();
    }

    /* -------------------------------------------------------- announcements */

    public function announce(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);
        $data = $request->validate(['title' => ['required', 'string', 'max:190'], 'body' => ['required', 'string', 'max:5000']]);

        CourseAnnouncement::create(['course_id' => $course->id, 'user_id' => Auth::id(), 'title' => clean_text($data['title']), 'body' => clean_html($data['body'])]);

        $ids = Enroll::where('course_id', $course->id)->where('status', 'success')->pluck('user_id');
        User::whereIn('id', $ids)->where('id', '!=', Auth::id())->each(fn (User $u) => $u->notify(new LearningNotice('announcement', (string) $course->title, route('course', $course->slug).'#announcements', null, clean_text($data['title']))));

        return back()->with('success', __('ui.tools.announced'));
    }

    public function deleteAnnouncement(int $id): RedirectResponse
    {
        $announcement = CourseAnnouncement::findOrFail($id);
        $this->manageableCourse($announcement->course_id);
        $announcement->delete();

        return back();
    }

    /* ------------------------------------------------------------ reminders */

    public function saveReminder(Request $request, int $course_id): RedirectResponse
    {
        $course = Course::findOrFail($course_id);
        abort_unless((bool) Auth::user()->isEnrolled($course->id), 403);

        $data = $request->validate(['days' => ['required', 'array', 'min:1'], 'days.*' => ['integer', 'between:1,7'], 'at' => ['required', 'date_format:H:i']]);

        LearningReminder::updateOrCreate(['user_id' => Auth::id(), 'course_id' => $course->id], ['days' => array_values(array_unique(array_map('intval', $data['days']))), 'at' => $data['at'], 'last_sent_on' => null]);

        return back()->with('success', __('ui.tools.reminder_saved'));
    }

    public function deleteReminder(int $course_id): RedirectResponse
    {
        LearningReminder::where('user_id', Auth::id())->where('course_id', $course_id)->delete();

        return back();
    }

    /* ------------------------------------------------------------ bookmarks */

    public function bookmark(int $content_id): JsonResponse
    {
        $lecture = Content::where('item_type', 'lecture')->findOrFail($content_id);
        $this->authorize('access', [Course::findOrFail($lecture->course_id), $lecture]);

        $existing = LectureBookmark::where('user_id', Auth::id())->where('content_id', $lecture->id);
        if ($existing->exists()) {
            $existing->delete();

            return response()->json(['bookmarked' => false]);
        }
        LectureBookmark::create(['user_id' => Auth::id(), 'content_id' => $lecture->id, 'course_id' => $lecture->course_id]);

        return response()->json(['bookmarked' => true]);
    }
}
