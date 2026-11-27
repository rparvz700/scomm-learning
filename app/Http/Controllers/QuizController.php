<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Support\TableSearch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Student side of quizzes: start, answer question by question, see results.
 * Authoring and reviewing quizzes is in App\Http\Controllers\Instructor\QuizController.
 */
class QuizController extends Controller
{
    public function quizView(string $slug, int $quiz_id)
    {
        $course = Course::whereSlug($slug)->firstOrFail();
        $this->authorize('view', $course);

        $quiz = Content::where('course_id', $course->id)->where('item_type', 'quiz')->findOrFail($quiz_id);
        $title = $quiz->title;
        $isEnrolled = Auth::user()->isEnrolled($course->id) ?: false;
        $course = $quiz->course;

        return view(theme('quiz'), compact('course', 'title', 'isEnrolled', 'quiz'));
    }

    public function start(Request $request): array
    {
        $request->validate(['quiz_id' => ['required', 'integer']]);

        $user = Auth::user();
        $quiz = Quiz::where('item_type', 'quiz')->findOrFail($request->quiz_id);
        $course = Course::findOrFail($quiz->course_id);

        abort_unless(Gate::allows('access', [$course, Content::find($quiz->id)]) && ($user->isEnrolled($course->id) || Gate::allows('manage', $course)), 403);

        $latest = $user->get_attempt($quiz->id);
        $used = Attempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count();
        $allowed = max(1, (int) $quiz->option('max_attempts', 1));

        // First attempt, or a retake once the previous one is finished and the instructor allows more.
        if (! $latest || ($latest->status === 'finished' && $used < $allowed)) {
            $timeLimit = (int) $quiz->option('time_limit');

            Attempt::create([
                'course_id' => $quiz->course_id,
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'questions_limit' => $quiz->option('questions_limit'),
                'status' => 'started',
                'quiz_gradable' => $quiz->quiz_gradable,
                'passing_percent' => (int) $quiz->option('passing_score'),
                'time_remaining' => $timeLimit.':00',
                'last_question_submitted_at' => Carbon::now(),
            ]);
            session()->forget('current_question');
        }

        return ['success' => 1, 'quiz_url' => route('quiz_attempt_url', $quiz->id)];
    }

    public function quizAttempting(int $quiz_id)
    {
        $quiz = Quiz::where('item_type', 'quiz')->findOrFail($quiz_id);
        $user = Auth::user();

        $attempt = $user->get_attempt($quiz_id);
        abort_unless($attempt && $attempt->status === 'started', 404);
        abort_unless($user->isEnrolled($quiz->course_id) || Gate::allows('manage', Course::findOrFail($quiz->course_id)), 403);

        $answered = Answer::where('attempt_id', $attempt->id)->get();
        $question_count = $quiz->questions()->count();
        $question_limits = $attempt->questions_limit ? min($question_count, (int) $attempt->questions_limit) : $question_count;

        // Out of time or every question answered: finish the attempt.
        if ($answered->count() >= $question_limits || ($this->hasTimeLimit($attempt) && $this->remainingSeconds($attempt) <= 0)) {
            $attempt->total_answered = $attempt->answers->count();
            $attempt->total_scores = $attempt->answers->sum('q_score');
            $attempt->status = 'finished';
            $attempt->ended_at = Carbon::now();
            $attempt->save_and_sync();

            return redirect($quiz->url);
        }

        $q_number = $answered->count() + 1;
        $title = $quiz->title;
        $answeredIds = $answered->pluck('question_id')->all();

        $question = session('current_question') ? Question::where('quiz_id', $quiz_id)->find(session('current_question')) : null;

        if (! $question || in_array($question->id, $answeredIds)) {
            $bankIds = QuestionBank::whereQuizId($quiz_id)->whereStatus(1)->pluck('id')->all();
            $query = $quiz->questions()->whereNotIn('id', $answeredIds);

            if ($bankIds) {
                $query->whereIn('question_bank_id', $bankIds);
            }

            $question = $quiz->random_question || ! $bankIds ? $query->inRandomOrder()->first() : $query->first();
        }

        abort_unless($question, 404);
        session(['current_question' => $question->id]);

        $limitSeconds = (int) $quiz->option('time_limit') * 60;
        $secondsLeft = $limitSeconds > 0 ? $this->remainingSeconds($attempt) : null;   // the server's clock, not the browser's

        return view(theme('quiz_attempt'), compact('title', 'quiz', 'attempt', 'question', 'answered', 'q_number', 'limitSeconds', 'secondsLeft'));
    }

    /** Save the answer to the current question and report whether it was right. */
    public function answerSubmit(Request $request, int $quiz_id): array
    {
        $request->validate(['questions' => ['required', 'array']]);

        $user = Auth::user();
        $attempt = $user->get_attempt($quiz_id);
        abort_unless($attempt && $attempt->status === 'started', 403);

        $this->tickClock($attempt);

        $is_correct = 0;
        $r_answer = 0;
        $feedback = null;
        $showEach = Content::find($quiz_id)?->option('show_answers', 'never') === 'after_each';

        foreach ($request->questions as $question_id => $answer) {
            $question = Question::where('quiz_id', $quiz_id)->findOrFail($question_id);

            // A question can only be answered once per attempt.
            if (Answer::where('attempt_id', $attempt->id)->where('question_id', $question->id)->exists()) {
                continue;
            }

            $answer = is_string($answer) ? $answer : json_encode($answer);
            $r_score = 0;

            if ($question->type === 'radio') {
                $correct = QuestionOption::whereQuestionId($question->id)->whereIsCorrect(1)->first();
                if ($correct && (string) $correct->id === $answer) {
                    $is_correct = 1;
                    $r_score = $question->score;
                } else {
                    $r_answer = $correct->id ?? 0;
                }
            } elseif ($question->type === 'checkbox') {
                $correctIds = QuestionOption::whereQuestionId($question->id)->whereIsCorrect(1)->pluck('id')->map(fn ($id) => (string) $id)->all();
                $given = array_map('strval', (array) json_decode($answer, true));

                // Exactly the correct options, nothing more, nothing less.
                if (! array_diff($given, $correctIds) && ! array_diff($correctIds, $given)) {
                    $is_correct = 1;
                    $r_score = $question->score;
                }
            }

            Answer::create([
                'quiz_id' => $quiz_id,
                'question_id' => $question->id,
                'user_id' => $user->id,
                'attempt_id' => $attempt->id,
                'answer' => $answer,
                'q_type' => $question->type,
                'q_score' => $question->score,
                'r_score' => $r_score,
                'is_correct' => $is_correct,
            ]);
            session()->forget('current_question');

            // the correct options are only sent when the quiz shows answers after each question
            if ($showEach && in_array($question->type, ['radio', 'checkbox'], true)) {
                $feedback = ['correct' => (bool) $is_correct, 'correct_ids' => QuestionOption::whereQuestionId($question->id)->whereIsCorrect(1)->pluck('id')->all()];
            }
        }

        return [
            'success' => 1,
            'quiz_url' => route('quiz_attempt_url', $quiz_id),
            'is_correct' => $is_correct,
            'r_answer' => $r_answer,
            'remaining_time' => $attempt->time_remaining,
            'feedback' => $feedback,
        ];
    }

    /** Server side remaining time of an attempt. */
    public function quizTimer(int $attempt_id): array
    {
        $attempt = Attempt::where('user_id', Auth::id())->findOrFail($attempt_id);

        return ['remaining' => $attempt->time_remaining, 'seconds' => $this->remainingSeconds($attempt)];
    }

    public function myQuizAttempts(Request $request)
    {
        $attempts = TableSearch::paginate(Auth::user()->my_quiz_attempts()->with('quiz', 'course')->orderByDesc('ended_at'), $request, ['quiz.title', 'course.title']);

        return view(theme('dashboard.quizzes.my_attempts'), ['title' => __t('my_quiz_attempts'), 'attempts' => $attempts]);
    }

    /* -------------------------------------------------------------- timing */

    private function hasTimeLimit(Attempt $attempt): bool
    {
        return (int) $attempt->quiz?->option('time_limit') > 0;
    }

    /** Seconds left: the stored "MM:SS" value minus the time since it was last stored. */
    private function remainingSeconds(Attempt $attempt): int
    {
        [$minutes, $seconds] = array_pad(array_map('intval', explode(':', (string) $attempt->time_remaining)), 2, 0);
        $stored = $minutes * 60 + $seconds;

        $since = $attempt->last_question_submitted_at
            ? (int) $attempt->last_question_submitted_at->diffInSeconds(Carbon::now(), true)
            : 0;

        return max(0, $stored - $since);
    }

    /** Persist the server computed remaining time (the client clock is never trusted). */
    private function tickClock(Attempt $attempt): void
    {
        if (! $this->hasTimeLimit($attempt)) {
            return;
        }

        $left = $this->remainingSeconds($attempt);

        $attempt->update([
            'time_remaining' => sprintf('%02d:%02d', intdiv($left, 60), $left % 60),
            'last_question_submitted_at' => Carbon::now(),
        ]);
    }
}
