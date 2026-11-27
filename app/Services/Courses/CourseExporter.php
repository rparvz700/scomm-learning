<?php

namespace App\Services\Courses;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Media;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a course into a summit-course document (schema v1). Pure data, no HTTP; learner data is never included.
 * Files are listed under "assets" (name, type, size) but their bytes are not part of the JSON.
 */
class CourseExporter
{
    private const LANG = 'en';

    /** @var array<string, array<string, mixed>> */
    private array $assets = [];

    /** @return array<string, mixed> */
    public function export(Course $course): array
    {
        $this->resetAssets();

        $sections = Section::where('course_id', $course->id)->orderBy('sort_order')->get()->map(fn ($section) => [
            'uid' => $section->uid,
            'title' => $this->text($section->section_name),
            'drip' => ($section->unlock_date || $section->unlock_days)
                ? ['date' => $section->unlock_date, 'days' => $section->unlock_days]
                : null,
            'items' => Content::where('section_id', $section->id)->orderBy('sort_order')->get()->map(fn (Content $item) => $this->item($item))->all(),
        ])->all();

        return [
            'format' => CourseSchema::FORMAT,
            'schema_version' => CourseSchema::VERSION,
            'exported_at' => now()->toIso8601String(),
            'exported_from' => ['app' => 'summit-learning', 'course_uid' => $course->uid],
            'course' => [
                'uid' => $course->uid,
                'slug' => $course->slug,
                'title' => $this->text($course->title),
                'subtitle' => $this->text($course->short_description),
                'description_html' => $this->text($course->description),
                'level' => $course->level === null ? null : (int) $course->level,
                'category' => $this->category($course->parent_category_id),
                'topic' => $this->category($course->category_id),
                'learning_objectives' => $this->lines($course->benefits),
                'requirements' => $this->lines($course->requirements),
                'instructors' => User::whereIn('id', DB::table('course_user')->where('course_id', $course->id)->select('user_id'))->orderBy('id')->pluck('email')->map(fn ($email) => ['email' => $email])->all(),
                'visibility' => ['companies' => [$course->company ?: 'all']],
                'enrolment' => [
                    'requires_approval' => (bool) $course->require_approval,
                    'requires_enrolment' => (bool) $course->require_enroll,
                    'requires_login' => (bool) $course->require_login,
                ],
                'estimated_minutes' => $course->total_video_time ? (int) round($course->total_video_time / 60) : null,
                'thumbnail' => $this->assetRef($course->thumbnail_id),
                'video' => $this->videoOut($course->video_src),
            ],
            'sections' => $sections,
            'assets' => array_values($this->assets),
            'extensions' => ['legacy' => ['hours_to_complete' => $course->hours_to_complete]],
        ];
    }

    private function resetAssets(): void
    {
        $this->assets = [];
    }

    /** @return array<string, mixed> */
    private function item(Content $item): array
    {
        $data = [
            'uid' => $item->uid,
            'type' => $item->item_type,
            'title' => $this->text($item->title),
            'text_html' => $this->text($item->text),
            'preview' => (bool) $item->is_preview,
            'video' => $this->videoOut($item->video_src),
            'settings' => [
                'options' => $item->options ? json_decode($item->options, true) : null,
                'quiz_gradable' => $item->quiz_gradable === null ? null : (bool) $item->quiz_gradable,
                'random_question' => $item->random_question === null ? null : (bool) $item->random_question,
            ],
            'resources' => $this->resources($item),
        ];

        if ($item->item_type === 'quiz') {
            $data['question_banks'] = $this->banks($item);
        }

        return $data;
    }

    /** @return list<array{asset: string}> */
    private function resources(Content $item): array
    {
        $out = [];

        foreach (Attachment::where('content_id', $item->id)->get() as $attachment) {
            if ($ref = $this->assetRef($attachment->media_id)) {
                $out[] = $ref;
            }
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function banks(Content $quiz): array
    {
        $questions = Question::where('quiz_id', $quiz->id)->orderBy('sort_order')->get();
        $banks = QuestionBank::where('quiz_id', $quiz->id)->orderBy('id')->get()
            ->mapWithKeys(fn (QuestionBank $bank) => [$bank->id => ['uid' => $bank->uid, 'title' => $bank->question_bank_title, 'questions' => []]])
            ->all();

        foreach ($questions as $question) {
            $bankId = (int) $question->question_bank_id;
            if (! isset($banks[$bankId])) {
                $bankId = 0;
                $banks[0] ??= ['uid' => $quiz->uid.'-default', 'title' => null, 'questions' => []];
            }
            $banks[$bankId]['questions'][] = [
                'uid' => $question->uid,
                'type' => (string) ($question->type ?: 'radio'),
                'text' => $this->text($question->title),
                'points' => $question->score === null ? null : (float) $question->score,
                'image' => $this->assetRef($question->image_id),
                'options' => QuestionOption::where('question_id', $question->id)->orderBy('sort_order')->get()->map(fn ($o) => [
                    'uid' => $o->uid,
                    'text' => $this->text($o->title),
                    'correct' => (bool) $o->is_correct,
                    'image' => $this->assetRef($o->image_id),
                ])->all(),
            ];
        }

        return array_values($banks);
    }

    /** Register a stored file in the asset list and return its reference, or null when it does not exist. @return array{asset: string}|null */
    private function assetRef(int|string|null $mediaId): ?array
    {
        $media = $mediaId ? Media::find($mediaId) : null;
        if (! $media) {
            return null;
        }

        $key = 'a-'.$media->id;
        $mime = (string) $media->mime_type;
        $this->assets[$key] ??= [
            'key' => $key,
            'kind' => match (true) {
                str_starts_with($mime, 'image/') => 'image',
                str_starts_with($mime, 'video/') => 'video',
                str_starts_with($mime, 'audio/') => 'audio',
                default => 'document',
            },
            'filename' => (string) ($media->name ?: $media->slug_ext ?: $key),
            'mime' => $media->mime_type,
            'bytes' => is_numeric($media->file_size) ? (int) $media->file_size : null,
        ];

        return ['asset' => $key];
    }

    /**
     * Video settings with media ids replaced by asset keys (uploaded video, poster and caption files), so the document does not depend on this database.
     *
     * @return array<string, mixed>|null
     */
    private function videoOut(?string $json): ?array
    {
        $video = $json ? json_decode($json, true) : null;
        if (! is_array($video)) {
            return null;
        }

        if (($video['source'] ?? null) === 'html5') {
            $video['asset'] = $this->assetRef($video['html5_video_id'] ?? null)['asset'] ?? null;
            $video['poster_asset'] = $this->assetRef($video['html5_video_poster_id'] ?? null)['asset'] ?? null;
            unset($video['html5_video_id'], $video['html5_video_poster_id']);
        }

        if (! empty($video['captions']) && is_array($video['captions'])) {
            $video['captions'] = array_values(array_filter(array_map(function ($c) {
                $ref = $this->assetRef($c['media_id'] ?? null);

                return $ref ? ['lang' => $c['lang'] ?? 'en', 'label' => $c['label'] ?? null, 'asset' => $ref['asset']] : null;
            }, $video['captions'])));
        }

        return $video;
    }

    private function category(?int $id): ?array
    {
        $category = $id ? Category::find($id) : null;

        return $category ? ['slug' => (string) $category->slug, 'name' => (string) $category->category_name] : null;
    }

    /** @return array<string, string|null>|null */
    private function text(?string $value): ?array
    {
        return $value === null || $value === '' ? null : [self::LANG => $value];
    }

    /** @return list<string> */
    private function lines(?string $value): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $value)), fn ($l) => $l !== ''));
    }
}
