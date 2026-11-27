<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Models\Content;
use App\Models\Course;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Course Q&A: students ask under a lecture, the course team replies. */
class DiscussionController extends Controller
{
    use ResolvesOwnedRecords;

    public function index()
    {
        return view(theme('dashboard.discussions.index'), ['title' => __t('discussions')]);
    }

    public function reply(int $discussion_id)
    {
        $discussion = Discussion::findOrFail($discussion_id);
        $this->manageableCourse($discussion->course_id);

        return view(theme('dashboard.discussions.reply'), ['title' => __t('discussions'), 'discussion' => $discussion]);
    }

    public function replyPost(Request $request, int $discussion_id): RedirectResponse
    {
        $request->validate(['message' => ['required', 'string'], 'title' => ['nullable', 'string', 'max:220']]);

        $discussion = Discussion::findOrFail($discussion_id);
        $course = Course::findOrFail($discussion->course_id);

        // Instructors reply from the dashboard; the question author may follow up on their own thread.
        abort_unless(Gate::allows('manage', $course) || $discussion->user_id === Auth::id(), 403);

        Discussion::create([
            'course_id' => $discussion->course_id,
            'content_id' => $discussion->content_id,
            'user_id' => Auth::id(),
            'discussion_id' => $discussion->id,
            'title' => clean_text($request->title),
            'message' => linkify(clean_html($request->message)),
        ]);
        $discussion->update(['replied' => 1]);

        return back()->with('success', 'Discussion replied');
    }

    public function askQuestion(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'message' => ['required', 'string'],
            'content_id' => ['required', 'integer'],
        ]);

        $content = Content::findOrFail($request->content_id);
        $course = Course::findOrFail($content->course_id);

        // Only people who can open the lecture can ask about it.
        $this->authorize('access', [$course, $content]);

        Discussion::create([
            'course_id' => $content->course_id,
            'content_id' => $content->id,
            'user_id' => Auth::id(),
            'title' => clean_text($request->title),
            'message' => linkify(clean_html($request->message)),
            'replied' => 0,
        ]);

        return redirect(url()->previous().'#course-discussion-wrap');
    }
}
