<?php

namespace App\Services\Courses;

use App\Models\Attachment;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Section;

/**
 * "Is this course ready to publish?" Returns plain findings (level, code, params, content id) the studio and the reviewer screen turn
 * into sentences (lang keys ui.studio.readiness.<code>). Errors block nothing by themselves: they are advice for the author and the reviewer.
 */
class ReadinessChecker
{
    /** @return list<array{level: string, code: string, params: array<string, string|int>, content_id: int|null}> */
    public function check(Course $course): array
    {
        $findings = [];
        $add = function (string $level, string $code, array $params = [], ?int $contentId = null) use (&$findings) {
            $findings[] = ['level' => $level, 'code' => $code, 'params' => $params, 'content_id' => $contentId];
        };

        if (trim((string) $course->short_description) === '') {
            $add('warning', 'no_subtitle');
        }
        if (trim(strip_tags((string) $course->description)) === '') {
            $add('error', 'no_description');
        }
        if (trim((string) $course->benefits) === '') {
            $add('warning', 'no_objectives');
        }
        if (! $course->thumbnail_id) {
            $add('warning', 'no_thumbnail');
        }

        $sections = Section::where('course_id', $course->id)->orderBy('sort_order')->get();
        $items = Content::where('course_id', $course->id)->orderBy('sort_order')->get();

        if ($items->isEmpty()) {
            $add('error', 'no_items');
        }

        foreach ($sections as $section) {
            if ($items->where('section_id', $section->id)->isEmpty()) {
                $add('warning', 'empty_section', ['section' => (string) $section->section_name]);
            }
        }

        foreach ($items->groupBy(fn ($i) => mb_strtolower(trim((string) $i->title))) as $title => $same) {
            if ($title !== '' && $same->count() > 1) {
                $add('warning', 'duplicate_title', ['title' => (string) $same->first()->title]);
            }
        }

        $withFiles = Attachment::whereIn('content_id', $items->pluck('id'))->pluck('content_id')->flip();

        foreach ($items as $item) {
            $title = (string) $item->title;

            if (trim($title) === '') {
                $add('error', 'untitled', [], $item->id);
            }

            if ($item->item_type === 'lecture') {
                $hasVideo = $item->video_src && ! empty(json_decode($item->video_src, true)['source'] ?? null);
                if (! $hasVideo && trim(strip_tags((string) $item->text)) === '' && ! $withFiles->has($item->id)) {
                    $add('error', 'empty_lecture', ['title' => $title], $item->id);
                }
            }

            if ($item->item_type === 'quiz') {
                $this->quiz($item, $title, $add);
            }
        }

        return $findings;
    }

    /** @param  list<array{level: string, code: string, params: array<string, string|int>, content_id: int|null}>  $findings */
    public function isReady(array $findings): bool
    {
        return collect($findings)->where('level', 'error')->isEmpty();
    }

    private function quiz(Content $quiz, string $title, callable $add): void
    {
        $questions = Question::where('quiz_id', $quiz->id)->get();

        if ($questions->isEmpty()) {
            $add('error', 'quiz_no_questions', ['title' => $title], $quiz->id);

            return;
        }

        $options = QuestionOption::whereIn('question_id', $questions->pluck('id'))->get()->groupBy('question_id');

        foreach ($questions->values() as $n => $question) {
            $rows = $options->get($question->id, collect());
            if ($question->type !== 'text' && $rows->count() < 2) {
                $add('error', 'question_few_options', ['title' => $title, 'n' => $n + 1], $quiz->id);
            } elseif ($question->type !== 'text' && $rows->where('is_correct', true)->isEmpty()) {
                $add('error', 'question_no_correct', ['title' => $title, 'n' => $n + 1], $quiz->id);
            }
        }
    }
}
