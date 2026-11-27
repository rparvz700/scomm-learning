<?php

namespace App\Services\Courses;

use App\Models\Attempt;
use App\Models\Content;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Quiz settings, questions and answer options for the studio. New questions go into an enabled question bank (the attempt flow only draws from enabled banks). */
class QuizEditor
{
    public const TYPES = ['radio', 'checkbox', 'text', 'textarea'];

    public function __construct(private readonly Content $quiz, private readonly User $by) {}

    /** @param  array{time_limit?: mixed, questions_limit?: mixed, passing_score?: mixed, max_attempts?: mixed, gradable?: mixed, show_answers?: mixed}  $data */
    public function updateSettings(array $data): void
    {
        $options = (array) json_decode((string) $this->quiz->options, true);
        $options['time_limit'] = max(0, (int) ($data['time_limit'] ?? 0));
        $options['questions_limit'] = max(0, (int) ($data['questions_limit'] ?? 0));
        $options['passing_score'] = min(100, max(0, (int) ($data['passing_score'] ?? 0)));
        $options['max_attempts'] = min(20, max(1, (int) ($data['max_attempts'] ?? 1)));
        $options['show_answers'] = in_array($data['show_answers'] ?? null, Attempt::SHOW_ANSWERS, true) ? $data['show_answers'] : 'never';

        $this->quiz->update(['options' => json_encode($options), 'quiz_gradable' => (bool) ($data['gradable'] ?? false)]);
    }

    /**
     * Create or update a question with its options.
     *
     * @param  array{title?: mixed, type?: mixed, score?: mixed, options?: list<array{id?: mixed, title?: mixed, correct?: mixed}>}  $data
     */
    public function saveQuestion(?int $questionId, array $data): Question
    {
        $title = trim(strip_tags((string) ($data['title'] ?? '')));
        $type = (string) ($data['type'] ?? 'radio');
        $options = collect($data['options'] ?? [])->map(fn ($o) => ['id' => $o['id'] ?? null, 'title' => trim(strip_tags((string) ($o['title'] ?? ''))), 'correct' => (bool) ($o['correct'] ?? false)])->filter(fn ($o) => $o['title'] !== '')->values();

        $errors = [];
        if ($title === '') {
            $errors['title'] = 'required';
        }
        if (! in_array($type, self::TYPES, true)) {
            $errors['type'] = 'invalid';
        }
        if (in_array($type, ['radio', 'checkbox'], true)) {
            if ($options->count() < 2) {
                $errors['options'] = 'few';
            } elseif ($options->where('correct', true)->isEmpty()) {
                $errors['options'] = 'no_correct';
            } elseif ($type === 'radio' && $options->where('correct', true)->count() > 1) {
                $errors['options'] = 'one_correct';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($questionId, $title, $type, $options, $data) {
            $question = $questionId
                ? Question::where('quiz_id', $this->quiz->id)->findOrFail($questionId)
                : new Question(['quiz_id' => $this->quiz->id, 'user_id' => $this->by->id, 'question_bank_id' => $this->bank()->id, 'sort_order' => (int) Question::where('quiz_id', $this->quiz->id)->max('sort_order') + 1]);

            $question->fill(['title' => mb_substr($title, 0, 500), 'type' => $type, 'score' => max(0, (float) ($data['score'] ?? 1))])->save();

            $keep = [];
            if (in_array($type, ['radio', 'checkbox'], true)) {
                foreach ($options as $i => $o) {
                    $row = $o['id'] ? QuestionOption::where('question_id', $question->id)->find($o['id']) : null;
                    $row ??= new QuestionOption(['question_id' => $question->id]);
                    $row->fill(['title' => mb_substr($o['title'], 0, 191), 'is_correct' => $o['correct'], 'sort_order' => $i + 1])->save();
                    $keep[] = $row->id;
                }
            }
            QuestionOption::where('question_id', $question->id)->whereNotIn('id', $keep ?: [0])->delete();

            return $question;
        });
    }

    public function deleteQuestion(int $questionId): void
    {
        $question = Question::where('quiz_id', $this->quiz->id)->findOrFail($questionId);
        QuestionOption::where('question_id', $question->id)->delete();
        $question->delete();
    }

    public function moveQuestion(int $questionId, int $direction): void
    {
        $ids = Question::where('quiz_id', $this->quiz->id)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $i = array_search($questionId, $ids, true);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);
        if ($i !== false && $j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        foreach ($ids as $n => $id) {
            Question::whereKey($id)->update(['sort_order' => $n + 1]);
        }
    }

    private function bank(): QuestionBank
    {
        return QuestionBank::where('quiz_id', $this->quiz->id)->where('status', 1)->orderBy('id')->first()
            ?? QuestionBank::create(['question_bank_title' => 'Questions', 'quiz_id' => $this->quiz->id, 'user_id' => $this->by->id, 'status' => 1]);
    }
}
