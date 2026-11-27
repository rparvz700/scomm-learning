<?php

namespace App\Livewire\Studio;

use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\Courses\QuizEditor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Quiz settings and questions, edited in place. */
class QuizBuilder extends Component
{
    use AuthorizesRequests;

    public int $quizId;

    /** @var array<string, mixed> */
    public array $settings = [];

    public ?int $editing = null;

    public bool $adding = false;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?string $notice = null;

    public function mount(int $quizId): void
    {
        $this->quizId = $quizId;
        $quiz = $this->quiz();
        $this->settings = [
            'time_limit' => (int) $quiz->option('time_limit', 0),
            'questions_limit' => (int) $quiz->option('questions_limit', 0),
            'passing_score' => (int) $quiz->option('passing_score', 0),
            'max_attempts' => (int) $quiz->option('max_attempts', 1),
            'gradable' => (bool) $quiz->quiz_gradable,
            'show_answers' => (string) $quiz->option('show_answers', 'never'),
        ];
    }

    private function quiz(): Content
    {
        $quiz = Content::where('item_type', 'quiz')->findOrFail($this->quizId);
        $this->authorize('manage', Course::with('instructors')->findOrFail($quiz->course_id));

        return $quiz;
    }

    private function editor(): QuizEditor
    {
        return new QuizEditor($this->quiz(), auth()->user());
    }

    public function saveSettings(): void
    {
        $this->editor()->updateSettings($this->settings);
        $this->notice = __('ui.org.saved');
    }

    public function newQuestion(): void
    {
        $this->adding = true;
        $this->editing = null;
        $this->form = ['title' => '', 'type' => 'radio', 'score' => 1, 'options' => [['id' => null, 'title' => '', 'correct' => true], ['id' => null, 'title' => '', 'correct' => false]]];
    }

    public function edit(int $id): void
    {
        $this->quiz();
        $q = Question::where('quiz_id', $this->quizId)->findOrFail($id);
        $this->editing = $id;
        $this->adding = false;
        $this->form = [
            'title' => (string) $q->title, 'type' => (string) $q->type, 'score' => (float) $q->score,
            'options' => QuestionOption::where('question_id', $id)->orderBy('sort_order')->get()->map(fn ($o) => ['id' => $o->id, 'title' => (string) $o->title, 'correct' => (bool) $o->is_correct])->all(),
        ];
    }

    public function addOption(): void
    {
        $this->form['options'][] = ['id' => null, 'title' => '', 'correct' => false];
    }

    public function removeOption(int $index): void
    {
        unset($this->form['options'][$index]);
        $this->form['options'] = array_values($this->form['options']);
    }

    public function markCorrect(int $index): void
    {
        if (($this->form['type'] ?? '') === 'radio') {
            foreach ($this->form['options'] as $i => $o) {
                $this->form['options'][$i]['correct'] = $i === $index;
            }
        } else {
            $this->form['options'][$index]['correct'] = ! ($this->form['options'][$index]['correct'] ?? false);
        }
    }

    public function saveQuestion(): void
    {
        try {
            $this->editor()->saveQuestion($this->editing, $this->form);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }
        $this->resetErrorBag();
        $this->editing = null;
        $this->adding = false;
        $this->notice = __('ui.org.saved');
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->adding = false;
        $this->resetErrorBag();
    }

    public function deleteQuestion(int $id): void
    {
        $this->editor()->deleteQuestion($id);
    }

    public function move(int $id, int $direction): void
    {
        $this->editor()->moveQuestion($id, $direction);
    }

    public function render()
    {
        $quiz = $this->quiz();
        $questions = Question::where('quiz_id', $quiz->id)->orderBy('sort_order')->orderBy('id')->get();
        $options = QuestionOption::whereIn('question_id', $questions->pluck('id'))->orderBy('sort_order')->get()->groupBy('question_id');

        return view('livewire.studio.quiz-builder', compact('quiz', 'questions', 'options'));
    }
}
