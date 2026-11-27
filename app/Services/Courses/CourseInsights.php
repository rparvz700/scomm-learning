<?php

namespace App\Services\Courses;

use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * Data-driven hints for the author: where learners stop, and which quiz questions are too easy or too hard.
 * Needs a minimum sample so a handful of people never triggers advice.
 */
class CourseInsights
{
    public const MIN_LEARNERS = 10;

    public const DROP_POINTS = 25;

    /** @return list<array{code: string, params: array<string, string|int>, content_id: int|null}> */
    public function suggestions(Course $course): array
    {
        return array_merge($this->dropOff($course), $this->questions($course));
    }

    /** @return list<array{code: string, params: array<string, string|int>, content_id: int|null}> */
    private function dropOff(Course $course): array
    {
        $enrolled = (int) DB::table('enrolls')->where('course_id', $course->id)->where('status', 'success')->count();
        if ($enrolled < self::MIN_LEARNERS) {
            return [];
        }

        $reached = Complete::where('course_id', $course->id)->whereNotNull('content_id')->selectRaw('content_id, count(distinct user_id) as n')->groupBy('content_id')->pluck('n', 'content_id');
        $out = [];
        $previous = null;

        foreach (Content::where('course_id', $course->id)->orderBy('sort_order')->get(['id', 'title']) as $lesson) {
            $rate = (int) round(($reached[$lesson->id] ?? 0) * 100 / $enrolled);
            if ($previous !== null && $previous - $rate >= self::DROP_POINTS) {
                $out[] = ['code' => 'drop_off', 'params' => ['title' => (string) $lesson->title, 'from' => $previous, 'to' => $rate], 'content_id' => $lesson->id];
            }
            $previous = $rate;
        }

        return $out;
    }

    /** @return list<array{code: string, params: array<string, string|int>, content_id: int|null}> */
    private function questions(Course $course): array
    {
        $quizIds = Content::where('course_id', $course->id)->where('item_type', 'quiz')->pluck('id');
        $stats = DB::table('answers')->whereIn('quiz_id', $quizIds)->selectRaw('question_id, count(*) as n, sum(case when is_correct then 1 else 0 end) as ok')->groupBy('question_id')->get();
        $questions = Question::whereIn('id', $stats->pluck('question_id'))->get()->keyBy('id');
        $out = [];

        foreach ($stats as $row) {
            if ($row->n < self::MIN_LEARNERS || ! $questions->has($row->question_id)) {
                continue;
            }
            $rate = (int) round($row->ok * 100 / $row->n);
            $q = $questions[$row->question_id];
            if ($rate >= 95) {
                $out[] = ['code' => 'too_easy', 'params' => ['question' => (string) $q->title, 'rate' => $rate], 'content_id' => $q->quiz_id];
            } elseif ($rate <= 30) {
                $out[] = ['code' => 'too_hard', 'params' => ['question' => (string) $q->title, 'rate' => $rate], 'content_id' => $q->quiz_id];
            }
        }

        return $out;
    }
}
