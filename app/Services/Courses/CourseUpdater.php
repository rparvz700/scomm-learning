<?php

namespace App\Services\Courses;

use App\Models\Attachment;
use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\ImportJob;
use App\Models\Media;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Import as update": apply a course document (or bundle) to the course it came from, matched by the stable ids (uid) inside the file.
 *
 * Sections, lessons, questions and answers that exist in both are updated IN PLACE, so learner progress, quiz attempts and certificates
 * stay attached. New ones are added. Ones that are not in the file are kept unless $removeMissing is set. The course's status, owner, slug,
 * ratings and enrolments never change. A version snapshot is taken first, and a dry run shows the exact result and rolls it back.
 */
class CourseUpdater extends CourseImporter
{
    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $notes = [];

    /** @var list<array<string, mixed>> the asset list of the document being applied */
    private array $documentAssets = [];

    /**
     * Find the course a document belongs to (by its uid) and check that the user may change it.
     *
     * @param  array<string, mixed>  $document
     */
    public function target(array $document, User $by): ?Course
    {
        $uid = (string) ($document['course']['uid'] ?? '');
        $course = $uid !== '' ? Course::with('instructors')->where('uid', $uid)->first() : null;

        return $course && Gate::forUser($by)->allows('manage', $course) ? $course : null;
    }

    /** @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null} */
    public function updateBundle(string $zipPath, User $by, bool $dryRun = false, bool $removeMissing = false, string $filename = 'course.zip'): array
    {
        return $this->runBundle($zipPath, $by, $dryRun, fn (array $document, callable $resolver) => $this->update($document, $by, $dryRun, $removeMissing, $filename, $resolver));
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    public function update(array $document, User $by, bool $dryRun = false, bool $removeMissing = false, string $filename = 'course.json', ?callable $assets = null): array
    {
        $errors = $this->schema->validate($document);
        if ($errors) {
            return $this->report(false, $errors);
        }

        $course = $this->target($document, $by);
        if (! $course) {
            return $this->report(false, ['course.uid' => [__('ui.studio.update_no_match')]]);
        }

        $this->assets = $assets;
        $this->missing = 0;
        $this->notes = [];
        $this->documentAssets = (array) ($document['assets'] ?? []);
        $this->counts = array_fill_keys(['sections_added', 'sections_updated', 'sections_removed', 'lessons_added', 'lessons_updated', 'lessons_removed', 'lessons_kept', 'questions_added', 'questions_updated', 'questions_removed', 'files_added', 'files_kept'], 0);

        try {
            DB::beginTransaction();

            $this->versions->snapshot($course, $by, 'Before update from '.$filename);   // the way back
            $this->updateCourse($course, $document);

            $seenItems = [];
            $seenSections = [];
            $existingItems = Content::where('course_id', $course->id)->get()->keyBy('uid');
            $existingSections = Section::where('course_id', $course->id)->get()->keyBy('uid');
            $order = 1;

            foreach ($document['sections'] as $sIndex => $sectionData) {
                $section = $existingSections->get($sectionData['uid'] ?? '');
                $attrs = ['section_name' => $this->pick($sectionData['title'] ?? null), 'unlock_date' => $sectionData['drip']['date'] ?? null, 'unlock_days' => $sectionData['drip']['days'] ?? null, 'sort_order' => $sIndex + 1];

                if ($section) {
                    $section->update($attrs);
                    $this->counts['sections_updated']++;
                } else {
                    $section = Section::create($attrs + ['course_id' => $course->id]);
                    $this->counts['sections_added']++;
                }
                $seenSections[] = $section->id;

                foreach ($sectionData['items'] as $itemData) {
                    $item = $existingItems->get($itemData['uid'] ?? '');

                    if ($item && $item->item_type === $itemData['type']) {
                        $this->updateItem($course, $section, $item, $itemData, $order++, $by, $removeMissing);
                        $seenItems[] = $item->id;
                        $this->counts['lessons_updated']++;
                    } else {
                        $before = Content::where('course_id', $course->id)->pluck('id');
                        $counts = array_fill_keys(['lectures', 'assignments', 'quizzes', 'questions'], 0);
                        $warnings = [];
                        $this->createItem($course, $section, $itemData, $order++, $by, $counts, $warnings);
                        $created = Content::where('course_id', $course->id)->whereNotIn('id', $before)->pluck('id')->all();
                        $seenItems = array_merge($seenItems, $created);
                        $this->counts['lessons_added']++;
                        $this->counts['questions_added'] += $counts['questions'];
                    }
                }
            }

            $this->handleMissing($course, $seenItems, $seenSections, $removeMissing);

            $course->refresh()->sync_everything();

            if ($this->assets === null && count($document['assets'] ?? []) > 0) {
                $this->notes[] = count($document['assets']).' file(s) are referenced but this JSON has none; use the .zip bundle to update files.';
            } elseif ($this->missing > 0) {
                $this->notes[] = "{$this->missing} referenced file(s) could not be imported (missing from the bundle, not an allowed type, or damaged); the existing ones were kept.";
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return $this->report(false, ['(update)' => [$e->getMessage()]]);
        }

        $report = $this->report(true, [], $this->notes, $this->counts, $course->id);
        $report['published'] = (int) $course->status === 1;
        $report['course_title'] = (string) $course->title;

        ImportJob::create(['user_id' => $by->id, 'filename' => $filename, 'status' => $dryRun ? 'previewed' : 'updated', 'course_id' => $course->id, 'report' => $report]);

        return $report;
    }

    /** @param  array<string, mixed>  $document */
    private function updateCourse(Course $course, array $document): void
    {
        $c = $document['course'];
        $category = $this->category($c['category'] ?? null, 0);
        $topic = $this->category($c['topic'] ?? null, 1);

        $data = [
            'title' => $this->pick($c['title']) ?: $course->title,
            'short_description' => $this->pick($c['subtitle'] ?? null),
            'description' => $this->pick($c['description_html'] ?? null),
            'benefits' => implode("\n", $c['learning_objectives'] ?? []),
            'requirements' => implode("\n", $c['requirements'] ?? []),
            'level' => $c['level'] ?? $course->level,
            'company' => ($c['visibility']['companies'][0] ?? null) ?: $course->company,
            'require_enroll' => $c['enrolment']['requires_enrolment'] ?? $course->require_enroll,
            'require_login' => $c['enrolment']['requires_login'] ?? $course->require_login,
            'require_approval' => $c['enrolment']['requires_approval'] ?? $course->require_approval,
            'last_updated_at' => now(),
        ];
        if ($category) {
            $data['parent_category_id'] = $category->id;
            $data['second_category_id'] = $category->id;
        }
        if ($topic) {
            $data['category_id'] = $topic->id;
        }

        // files: keep the current one when the file holds the same (name and size), replace it when it differs, leave it alone when the file has none
        $thumb = $c['thumbnail']['asset'] ?? null;
        if ($thumb && ! $this->sameFile($course->thumbnail_id, $document, $thumb) && ($id = $this->media($thumb))) {
            $data['thumbnail_id'] = $id;
            $this->counts['files_added']++;
        }
        if (! empty($c['video']) && ($video = $this->videoIn($c['video']))) {
            $data['video_src'] = json_encode($video);
        }

        $course->update($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateItem(Course $course, Section $section, Content $item, array $data, int $order, User $by, bool $removeMissing): void
    {
        $settings = $data['settings'] ?? [];
        $attrs = [
            'section_id' => $section->id,
            'sort_order' => $order,
            'title' => $this->pick($data['title']),
            'text' => $this->pick($data['text_html'] ?? null),
            'is_preview' => (bool) ($data['preview'] ?? false),
            'options' => ! empty($settings['options']) ? json_encode($settings['options']) : $item->options,
            'quiz_gradable' => $settings['quiz_gradable'] ?? $item->quiz_gradable,
            'random_question' => $settings['random_question'] ?? $item->random_question,
        ];

        if (! empty($data['video'])) {
            $video = $this->videoIn($data['video']);
            if ($video) {
                $attrs['video_src'] = json_encode($video);
            }
        } elseif (array_key_exists('video', $data)) {
            $attrs['video_src'] = null;   // the file says "no video"
        }

        $item->update($attrs);
        $this->updateResources($course, $item, $data, $by, $removeMissing);

        if ($item->item_type === 'quiz') {
            $this->updateQuiz($item, $data['question_banks'] ?? [], $by, $removeMissing);
        }
    }

    /** @param  array<string, mixed>  $data */
    private function updateResources(Course $course, Content $item, array $data, User $by, bool $removeMissing): void
    {
        $current = Attachment::where('content_id', $item->id)->get();
        $keep = [];

        foreach ($data['resources'] ?? [] as $resource) {
            $key = $resource['asset'] ?? null;
            $asset = collect($this->documentAssets)->firstWhere('key', $key);
            $existing = $asset ? $current->first(fn ($a) => $this->sameMedia($a->media_id, $asset)) : null;

            if ($existing) {
                $keep[] = $existing->id;
                $this->counts['files_kept']++;
            } elseif ($mediaId = $this->media($key)) {
                $new = Attachment::create(['belongs_course_id' => $course->id, 'content_id' => $item->id, 'user_id' => $by->id, 'media_id' => $mediaId, 'hash_id' => Str::lower(Str::random(40))]);
                $keep[] = $new->id;
                $this->counts['files_added']++;
            }
        }

        if ($removeMissing && $this->assets !== null) {
            Attachment::where('content_id', $item->id)->whereNotIn('id', $keep ?: [0])->delete();   // the media itself stays in the library
        }
    }

    /**
     * @param  list<array<string, mixed>>  $banks
     */
    private function updateQuiz(Content $quiz, array $banks, User $by, bool $removeMissing): void
    {
        $existingBanks = QuestionBank::where('quiz_id', $quiz->id)->get()->keyBy('uid');
        $existingQuestions = Question::where('quiz_id', $quiz->id)->get()->keyBy('uid');
        $seenQuestions = [];

        foreach ($banks as $bankData) {
            $bank = $existingBanks->get($bankData['uid'] ?? '') ?? QuestionBank::create(['question_bank_title' => $bankData['title'] ?? null, 'quiz_id' => $quiz->id, 'user_id' => $by->id, 'status' => 1]);
            $bank->update(['question_bank_title' => $bankData['title'] ?? $bank->question_bank_title]);

            foreach ($bankData['questions'] as $qIndex => $q) {
                $attrs = ['question_bank_id' => $bank->id, 'title' => Str::limit((string) $this->pick($q['text']), 500, ''), 'type' => $q['type'], 'score' => $q['points'] ?? 1, 'sort_order' => $qIndex + 1];
                if ($img = $this->media($q['image']['asset'] ?? null)) {
                    $attrs['image_id'] = $img;
                }

                $question = $existingQuestions->get($q['uid'] ?? '');
                if ($question) {
                    $question->update($attrs);
                    $this->counts['questions_updated']++;
                } else {
                    $question = Question::create($attrs + ['user_id' => $by->id, 'quiz_id' => $quiz->id]);
                    $this->counts['questions_added']++;
                }
                $seenQuestions[] = $question->id;

                $optionRows = QuestionOption::where('question_id', $question->id)->orderBy('sort_order')->orderBy('id')->get();
                $existingOptions = $optionRows->keyBy('uid');
                $seenOptions = [];
                foreach ($q['options'] as $oIndex => $o) {
                    $oAttrs = ['title' => $this->pick($o['text']), 'is_correct' => (bool) $o['correct'], 'sort_order' => $oIndex + 1];
                    if ($img = $this->media($o['image']['asset'] ?? null)) {
                        $oAttrs['image_id'] = $img;
                    }
                    $option = $existingOptions->get($o['uid'] ?? '') ?? (empty($o['uid']) ? $optionRows->values()->get($oIndex) : null);   // files from before option ids existed match by position
                    $option ? $option->update($oAttrs) : ($option = QuestionOption::create($oAttrs + ['question_id' => $question->id]));
                    $seenOptions[] = $option->id;
                }
                if ($removeMissing) {
                    QuestionOption::where('question_id', $question->id)->whereNotIn('id', $seenOptions ?: [0])->delete();
                }
            }
        }

        if ($removeMissing) {
            foreach (Question::where('quiz_id', $quiz->id)->whereNotIn('id', $seenQuestions ?: [0])->get() as $gone) {
                QuestionOption::where('question_id', $gone->id)->delete();
                $gone->delete();
                $this->counts['questions_removed']++;
            }
        }
    }

    /** @param  list<int>  $seenItems  @param  list<int>  $seenSections */
    private function handleMissing(Course $course, array $seenItems, array $seenSections, bool $removeMissing): void
    {
        $missing = Content::where('course_id', $course->id)->whereNotIn('id', $seenItems ?: [0])->get();

        if (! $removeMissing) {
            $this->counts['lessons_kept'] = $missing->count();
            if ($missing->isNotEmpty()) {
                $this->notes[] = $missing->count().' lesson(s) in the course are not in the file and were kept: '.$missing->pluck('title')->take(5)->implode(', ').($missing->count() > 5 ? ' ...' : '');
            }

            return;
        }

        foreach ($missing as $item) {
            $learners = Complete::where('content_id', $item->id)->distinct()->count('user_id');
            if ($learners > 0) {
                $this->notes[] = "Removed \"{$item->title}\" and the progress of {$learners} learner(s) on it.";
            }
            $item->deleteWithDependencies();
            $this->counts['lessons_removed']++;
        }

        foreach (Section::where('course_id', $course->id)->whereNotIn('id', $seenSections ?: [0])->get() as $section) {
            if (! Content::where('section_id', $section->id)->exists()) {
                $section->delete();
                $this->counts['sections_removed']++;
            }
        }
    }

    /** Is the stored media the same file as the asset (same name and size)? */
    private function sameMedia(int|string|null $mediaId, array $asset): bool
    {
        $media = $mediaId ? Media::find($mediaId) : null;

        return $media
            && (string) $media->name === (string) ($asset['filename'] ?? '')
            && (empty($asset['bytes']) || ! is_numeric($media->file_size) || (int) $media->file_size === (int) $asset['bytes']);
    }

    /** @param  array<string, mixed>  $document */
    private function sameFile(int|string|null $mediaId, array $document, string $key): bool
    {
        $asset = collect($document['assets'] ?? [])->firstWhere('key', $key);

        return $asset !== null && $this->sameMedia($mediaId, $asset);
    }
}
