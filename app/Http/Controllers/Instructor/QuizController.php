<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Content;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Support\TableSearch;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Quiz authoring (quiz item, question banks, questions) and attempt review for instructors. */
class QuizController extends Controller
{
    use ResolvesOwnedRecords;

    /* -------------------------------------------------------------- quiz item */

    public function newQuiz(Request $request, int $course_id): array
    {
        $course = $this->manageableCourse($course_id);

        $validation = Validator::make($request->input(), [
            'title' => ['required', 'string', 'max:191'],
            'section_id' => ['required', Rule::exists('sections', 'id')->where('course_id', $course->id)],
        ]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $quiz = Content::create([
            'user_id' => Auth::id(),
            'course_id' => $course->id,
            'section_id' => $request->section_id,
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content'),
            'text' => clean_html($request->description),
            'item_type' => 'quiz',
            'status' => 1,
            'sort_order' => next_curriculum_item_id($course->id),
        ]);
        $quiz->save_and_sync();

        return ['success' => true, 'item_id' => $quiz->id];
    }

    public function updateQuiz(Request $request, int $course_id, int $item_id): array
    {
        $course = $this->manageableCourse($course_id);
        $quiz = Content::where('course_id', $course->id)->where('item_type', 'quiz')->findOrFail($item_id);

        $validation = Validator::make($request->input(), ['title' => ['required', 'string', 'max:191']]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        // Enabled question banks: everything not posted is disabled.
        $enabled = array_filter((array) $request->question_banks);
        QuestionBank::where('quiz_id', $quiz->id)->update(['status' => 0]);
        if ($enabled) {
            QuestionBank::where('quiz_id', $quiz->id)->whereIn('id', $enabled)->update(['status' => 1]);
        }

        $quiz->save_and_sync([
            'title' => clean_text($request->title),
            'slug' => unique_slug($request->title, 'Content', $quiz->id),
            'text' => clean_html($request->description),
            'options' => json_encode($request->quiz_option),
            'quiz_gradable' => $request->quiz_gradable,
            'random_question' => $request->random_question ?: '0',
        ]);

        return ['success' => true];
    }

    /* --------------------------------------------------------- banks & questions */

    public function createQuestionBank(Request $request, int $course_id, int $quiz_id): array
    {
        $course = $this->manageableCourse($course_id);
        $quiz = Content::where('course_id', $course->id)->where('item_type', 'quiz')->findOrFail($quiz_id);

        $validation = Validator::make($request->input(), ['question_bank_title' => ['required', 'string', 'max:255']]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        QuestionBank::create([
            'user_id' => Auth::id(),
            'quiz_id' => $quiz->id,
            'question_bank_title' => clean_text($request->question_bank_title),
            'status' => 1,
        ]);

        return ['success' => true, 'quiz_id' => $quiz->id];
    }

    public function createQuestion(Request $request, int $course_id, int $quiz_id): array
    {
        $course = $this->manageableCourse($course_id);
        $quiz = Content::where('course_id', $course->id)->where('item_type', 'quiz')->findOrFail($quiz_id);

        $validation = Validator::make($request->input(), [
            'question_title' => ['required', 'string', 'max:500'],
            'question_type' => ['required', Rule::in(array_keys(question_types()))],
            'score' => ['nullable', 'numeric', 'min:0'],
        ]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        $question = DB::transaction(function () use ($request, $quiz) {
            $question = Question::create([
                'user_id' => Auth::id(),
                'quiz_id' => $quiz->id,
                'title' => clean_text($request->question_title),
                'image_id' => $request->image_id,
                'type' => $request->question_type,
                'score' => $request->score,
                'sort_order' => (int) Question::where('quiz_id', $quiz->id)->max('sort_order') + 1,
                'question_bank_id' => $request->question_bank,
            ]);

            $this->saveOptions($question, (array) $request->options);

            return $question;
        });

        return ['success' => true, 'quiz_id' => $question->quiz_id];
    }

    public function loadQuestions(Request $request): array
    {
        $quiz = $this->manageableContent($request->quiz_id, 'quiz');

        return ['success' => 1, 'html' => view_template_part('dashboard.courses.quiz.questions', compact('quiz'))];
    }

    public function loadQuestionBanks(Request $request): array
    {
        $quiz = $this->manageableContent($request->quiz_id, 'quiz');

        return ['success' => 1, 'html' => view_template_part('dashboard.courses.quiz.question_bank_dropdown', compact('quiz'))];
    }

    public function editQuestion(Request $request): array
    {
        $question = $this->manageableQuestion($request->question_id);

        return ['success' => 1, 'html' => view_template_part('dashboard.courses.quiz.edit_question', compact('question'))];
    }

    public function updateQuestion(Request $request): array
    {
        $question = $this->manageableQuestion($request->question_id);

        $validation = Validator::make($request->input(), [
            'question_title' => ['required', 'string', 'max:500'],
            'score' => ['nullable', 'numeric', 'min:0'],
        ]);
        if ($validation->fails()) {
            return ['success' => false, 'error_msg' => $this->ajaxErrorHtml($validation->errors()->toArray())];
        }

        DB::transaction(function () use ($request, $question) {
            $question->update([
                'title' => clean_text($request->question_title),
                'image_id' => $request->image_id,
                'score' => $request->score,
                'question_bank_id' => $request->question_bank,
            ]);

            $this->saveOptions($question, (array) $request->options);
        });

        return ['success' => true, 'quiz_id' => $question->quiz_id];
    }

    public function sortQuestions(Request $request): void
    {
        foreach ((array) $request->questions as $position => $questionId) {
            $question = Question::find($questionId);
            if ($question) {
                $this->manageableQuestion($question->id);
                $question->update(['sort_order' => $position]);
            }
        }
    }

    public function deleteQuestion(Request $request): void
    {
        $this->manageableQuestion($request->question_id)->delete_sync();
    }

    public function deleteOption(Request $request): void
    {
        $option = QuestionOption::findOrFail($request->option_id);
        $this->manageableQuestion($option->question_id);

        $option->delete();
    }

    /** Create/update the options posted by the question form ("{index}" is the JS template row). */
    private function saveOptions(Question $question, array $options): void
    {
        $sort = 0;

        foreach (Arr::except($options, '{index}') as $option) {
            $data = [
                'question_id' => $question->id,
                'title' => Arr::get($option, 'title'),
                'image_id' => Arr::get($option, 'image_id'),
                'd_pref' => Arr::get($option, 'd_pref'),
                'is_correct' => (int) Arr::get($option, 'is_correct'),
                'sort_order' => ++$sort,
            ];

            // Updating an existing option only if it really belongs to this question.
            $existing = Arr::get($option, 'option_id')
                ? QuestionOption::where('question_id', $question->id)->find(Arr::get($option, 'option_id'))
                : null;

            $existing ? $existing->update($data) : QuestionOption::create($data);
        }
    }

    /* --------------------------------------------------------- attempt review */

    public function quizCourses(Request $request)
    {
        $courses = TableSearch::paginate(Auth::user()->courses()->has('quizzes')->with('media')->withCount('quiz_attempts'), $request, ['courses.title']);

        return view(theme('dashboard.quizzes.index'), ['title' => __t('quiz_attempts'), 'courses' => $courses]);
    }

    public function quizzes(int $course_id)
    {
        $course = $this->manageableCourse($course_id);

        return view(theme('dashboard.quizzes.quizzes'), ['title' => __t('quizzes'), 'course' => $course]);
    }

    public function attempts(Request $request, int $quiz_id)
    {
        $quiz = Quiz::where('item_type', 'quiz')->findOrFail($quiz_id);
        $this->manageableCourse($quiz->course_id);

        $attempts = TableSearch::paginate($quiz->attempts()->with('user')->orderByDesc('ended_at'), $request, ['user.name', 'user.email']);

        return view(theme('dashboard.quizzes.attempts'), ['title' => __t('quiz_attempts'), 'quiz' => $quiz, 'attempts' => $attempts]);
    }

    public function attemptDetail(int $attempt_id)
    {
        $attempt = $this->manageableAttempt($attempt_id);

        return view(theme('dashboard.quizzes.attempt'), ['title' => __t('review_attempt'), 'attempt' => $attempt]);
    }

    public function attemptReview(Request $request, int $attempt_id): RedirectResponse
    {
        $attempt = $this->manageableAttempt($attempt_id);

        if ($request->review_btn === 'delete') {
            DB::transaction(function () use ($attempt) {
                complete_content(Content::find($attempt->quiz_id), $attempt->user_id, 'delete');
                Answer::where('attempt_id', $attempt->id)->delete();
                $attempt->delete();
            });

            return redirect(route('quiz_attempts', $attempt->quiz_id))->with('success', 'Attempt has been deleted');
        }

        if (is_array($request->answers) && $request->answers) {
            foreach ($request->answers as $answer_id => $answer) {
                // Only answers that belong to this attempt can be graded here.
                Answer::where('attempt_id', $attempt->id)->whereKey($answer_id)->update([
                    'r_score' => Arr::get($answer, 'review_score'),
                    'is_correct' => (int) Arr::get($answer, 'is_correct'),
                ]);
            }

            $attempt->save_and_sync([
                'reviewer_id' => Auth::id(),
                'status' => 'finished',
                'is_reviewed' => 1,
                'reviewed_at' => Carbon::now(),
            ]);
        }

        return back()->with('success', 'reviewed');
    }
}
