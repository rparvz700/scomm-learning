<?php

namespace App\Services\Courses;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\ImportJob;
use App\Models\Media;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use App\Services\MediaService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Creates a NEW draft course from a summit-course document (ids are regenerated, nothing existing is touched).
 * A dry run performs the whole import inside a transaction and rolls it back, so the report is exactly what a real import would do.
 * Restoring a version is the same operation: import the snapshot as a new draft.
 */
class CourseImporter
{
    /** @var (callable(string): ?int)|null turns an asset key into a stored media id (or null when the file is unavailable) */
    protected $assets = null;

    protected int $missing = 0;

    public function __construct(
        protected readonly CourseSchema $schema,
        protected readonly CourseVersions $versions,
        protected readonly CourseBundle $bundle,
        protected readonly MediaService $media,
    ) {}

    /**
     * Import a .zip bundle: the course AND its files, ready to use. A dry run validates everything (including which files would be refused)
     * and stores nothing.
     *
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    public function importBundle(string $zipPath, User $by, bool $dryRun = false, string $filename = 'course.zip'): array
    {
        return $this->runBundle($zipPath, $by, $dryRun, fn (array $document, callable $resolver) => $this->import($document, $by, $dryRun, $filename, $resolver));
    }

    /**
     * Open a bundle, hand its document and a file resolver to $call, and clean up (temp folder; files stored by a failed run).
     *
     * @param  callable(array<string, mixed>, callable(string): ?int): array<string, mixed>  $call
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    protected function runBundle(string $zipPath, User $by, bool $dryRun, callable $call): array
    {
        try {
            $opened = $this->bundle->open($zipPath);
        } catch (BundleException $e) {
            return $this->report(false, ['(bundle)' => [$e->getMessage()]]);
        }

        $created = [];
        $refused = [];
        $cache = [];

        $resolver = function (string $key) use ($opened, $by, $dryRun, &$created, &$refused, &$cache): ?int {
            if (array_key_exists($key, $cache)) {
                return $cache[$key];
            }
            $path = $opened['files'][$key] ?? null;
            $asset = collect($opened['document']['assets'] ?? [])->firstWhere('key', $key);
            if (! $path || ! is_file($path)) {
                return $cache[$key] = null;
            }

            $file = new UploadedFile($path, (string) ($asset['filename'] ?? basename($path)), null, null, true);
            if ($reason = $this->media->rejectionReason($file)) {
                $refused[] = ($asset['filename'] ?? $key).' ('.$reason.')';

                return $cache[$key] = null;
            }
            if ($dryRun) {
                return $cache[$key] = -1;   // would be stored
            }

            $stored = $this->media->store($file, $by);
            $created[] = $stored;

            return $cache[$key] = $stored->id;
        };

        try {
            $report = $call($opened['document'], $resolver);
        } finally {
            $this->bundle->cleanup($opened['dir']);
        }

        if (! $report['ok']) {
            foreach ($created as $stored) {
                $this->media->delete($stored);   // nothing half-imported is left behind
            }

            return $report;
        }

        $report['counts']['files'] = $dryRun ? count(array_filter($cache, fn ($v) => $v !== null)) : count($created);
        foreach (array_unique($refused) as $name) {
            $report['warnings'][] = 'File not imported: '.$name;
        }

        return $report;
    }

    /**
     * Import a document whose files are already stored in this portal (duplicate a course, restore a version): the asset keys
     * ("a-<media id>") point at the existing media, nothing is copied.
     *
     * @param  array<string, mixed>  $document
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    public function importReusingMedia(array $document, User $by, string $filename): array
    {
        $resolver = function (string $key): ?int {
            $id = (int) Str::after($key, 'a-');

            return $id > 0 && Media::whereKey($id)->exists() ? $id : null;
        };

        return $this->import($document, $by, false, $filename, $resolver);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    public function import(array $document, User $by, bool $dryRun = false, string $filename = 'course.json', ?callable $assets = null): array
    {
        $this->assets = $assets;
        $this->missing = 0;

        $errors = $this->schema->validate($document);

        if ($errors) {
            return $this->report(false, $errors);
        }

        $warnings = [];
        $counts = ['sections' => 0, 'lectures' => 0, 'assignments' => 0, 'quizzes' => 0, 'questions' => 0];
        $courseId = null;

        try {
            DB::beginTransaction();

            $course = $this->createCourse($document, $by);
            $courseId = $course->id;

            foreach ($document['sections'] as $sIndex => $sectionData) {
                $section = Section::create([
                    'course_id' => $course->id,
                    'section_name' => $this->pick($sectionData['title'] ?? null),
                    'unlock_date' => $sectionData['drip']['date'] ?? null,
                    'unlock_days' => $sectionData['drip']['days'] ?? null,
                    'sort_order' => $sIndex + 1,
                ]);
                $counts['sections']++;

                foreach ($sectionData['items'] as $iIndex => $itemData) {
                    $this->createItem($course, $section, $itemData, $iIndex + 1, $by, $counts, $warnings);
                }
            }

            $course->sync_everything();
            $this->attachInstructors($course, $document['course']['instructors'] ?? [], $by, $warnings);

            if ($this->assets === null && count($document['assets'] ?? []) > 0) {
                $warnings[] = count($document['assets']).' file(s) are referenced by this course but are not part of the JSON; attach them again in the course editor, or export and import the .zip bundle.';
            } elseif ($this->missing > 0) {
                $warnings[] = "{$this->missing} referenced file(s) could not be imported (missing from the bundle, not an allowed type, or damaged); attach them again in the course editor.";
            }

            if ($dryRun) {
                DB::rollBack();
                $courseId = null;
            } else {
                $this->versions->snapshot($course, $by, 'Imported from '.$filename);
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();

            return $this->report(false, ['(import)' => [$e->getMessage()]]);
        }

        $report = $this->report(true, [], $warnings, $counts, $courseId);

        ImportJob::create([
            'user_id' => $by->id,
            'filename' => $filename,
            'status' => $dryRun ? 'previewed' : 'imported',
            'course_id' => $courseId,
            'report' => $report,
        ]);

        return $report;
    }

    /** @param  array<string, mixed>  $document */
    protected function createCourse(array $document, User $by): Course
    {
        $c = $document['course'];
        $title = $this->pick($c['title']) ?: 'Imported course';
        $companies = $c['visibility']['companies'] ?? ['all'];

        $topic = $this->category($c['topic'] ?? null, 1);
        $category = $this->category($c['category'] ?? null, 0);

        return Course::create([
            'user_id' => $by->id,
            'title' => $title,
            'slug' => unique_slug($title),
            'short_description' => $this->pick($c['subtitle'] ?? null),
            'description' => $this->pick($c['description_html'] ?? null),
            'benefits' => implode("\n", $c['learning_objectives'] ?? []),
            'requirements' => implode("\n", $c['requirements'] ?? []),
            'level' => $c['level'] ?? 0,
            'parent_category_id' => $category?->id,
            'second_category_id' => $category?->id,
            'category_id' => $topic?->id,
            'thumbnail_id' => $this->media($c['thumbnail']['asset'] ?? null),
            'video_src' => ! empty($c['video']) ? ($this->videoIn($c['video']) ? json_encode($this->videoIn($c['video'])) : null) : null,
            'status' => 0,                       // always a draft: publishing goes through the normal approval
            'company' => $companies[0] ?? 'all',
            'require_enroll' => $c['enrolment']['requires_enrolment'] ?? true,
            'require_login' => $c['enrolment']['requires_login'] ?? true,
            'require_approval' => $c['enrolment']['requires_approval'] ?? false,
            'hours_to_complete' => $document['extensions']['legacy']['hours_to_complete'] ?? '1',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, int>  $counts
     * @param  list<string>  $warnings
     */
    protected function createItem(Course $course, Section $section, array $data, int $order, User $by, array &$counts, array &$warnings): void
    {
        $type = $data['type'];
        $settings = $data['settings'] ?? [];

        $item = Content::create([
            'user_id' => $by->id,
            'course_id' => $course->id,
            'section_id' => $section->id,
            'title' => $this->pick($data['title']),
            'slug' => unique_slug($this->pick($data['title']) ?: 'item', 'Content'),
            'text' => $this->pick($data['text_html'] ?? null),
            'video_src' => ! empty($data['video']) ? ($this->videoIn($data['video']) ? json_encode($this->videoIn($data['video'])) : null) : null,
            'item_type' => $type,
            'is_preview' => (bool) ($data['preview'] ?? false),
            'status' => 1,
            'sort_order' => $order,
            'options' => ! empty($settings['options']) ? json_encode($settings['options']) : null,
            'quiz_gradable' => $settings['quiz_gradable'] ?? null,
            'random_question' => $settings['random_question'] ?? true,
        ]);

        $counts[match ($type) {
            'lecture' => 'lectures', 'assignment' => 'assignments', default => 'quizzes'
        }]++;

        foreach ($data['question_banks'] ?? [] as $bankData) {
            $bank = QuestionBank::create([
                'question_bank_title' => $bankData['title'] ?? null,
                'quiz_id' => $item->id,
                'user_id' => $by->id,
                'status' => 1,
            ]);

            foreach ($bankData['questions'] as $qIndex => $q) {
                $question = Question::create([
                    'user_id' => $by->id,
                    'quiz_id' => $item->id,
                    'question_bank_id' => $bank->id,
                    'title' => Str::limit((string) $this->pick($q['text']), 500, ''),
                    'type' => $q['type'],
                    'score' => $q['points'] ?? 1,
                    'image_id' => $this->media($q['image']['asset'] ?? null),
                    'sort_order' => $qIndex + 1,
                ]);
                $counts['questions']++;

                foreach ($q['options'] as $oIndex => $o) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'title' => $this->pick($o['text']),
                        'is_correct' => (bool) $o['correct'],
                        'image_id' => $this->media($o['image']['asset'] ?? null),
                        'sort_order' => $oIndex + 1,
                    ]);
                }
            }
        }

        foreach ($data['resources'] ?? [] as $resource) {
            if ($mediaId = $this->media($resource['asset'] ?? null)) {
                Attachment::create(['belongs_course_id' => $course->id, 'content_id' => $item->id, 'user_id' => $by->id, 'media_id' => $mediaId, 'hash_id' => Str::lower(Str::random(40))]);
            }
        }
    }

    /** Media id for an asset key through the resolver; counts the ones that cannot be provided. */
    protected function media(?string $key): ?int
    {
        if ($key === null || $key === '' || $this->assets === null) {
            return null;
        }

        $id = ($this->assets)($key);
        if ($id === null) {
            $this->missing++;
        }

        return $id;
    }

    /**
     * Video settings from a document: uploaded video, poster and caption files become media ids of this system again.
     *
     * @param  array<string, mixed>  $video
     * @return array<string, mixed>|null
     */
    protected function videoIn(array $video): ?array
    {
        if (($video['source'] ?? null) === 'html5') {
            $id = $this->media($video['asset'] ?? null);
            if (! $id) {
                return null;   // an uploaded video that is not in the bundle cannot be played
            }
            $video['html5_video_id'] = $id;
            if ($poster = $this->media($video['poster_asset'] ?? null)) {
                $video['html5_video_poster_id'] = $poster;
            }
            unset($video['asset'], $video['poster_asset']);
        }

        if (! empty($video['captions']) && is_array($video['captions'])) {
            $video['captions'] = array_values(array_filter(array_map(function ($c) {
                $id = $this->media($c['asset'] ?? null);

                return $id ? ['lang' => $c['lang'] ?? 'en', 'label' => $c['label'] ?? null, 'media_id' => $id] : null;
            }, $video['captions'])));
        }

        return $video;
    }

    /** @param  list<array<string, mixed>>  $instructors */
    protected function attachInstructors(Course $course, array $instructors, User $by, array &$warnings): void
    {
        $ids = [$by->id];

        foreach ($instructors as $row) {
            $user = User::where('email', mb_strtolower($row['email']))->first();
            if ($user && $user->isInstructor()) {
                $ids[] = $user->id;
            } elseif (! $user) {
                $warnings[] = "Instructor {$row['email']} has no account here and was skipped.";
            }
        }

        foreach (array_unique($ids) as $id) {
            $course->instructors()->attach($id, ['added_at' => Carbon::now()]);
        }
    }

    /** @param  array{slug?: string, name?: string}|null  $data */
    protected function category(?array $data, int $step): ?Category
    {
        if (! $data || empty($data['name'])) {
            return null;
        }

        return Category::firstOrCreate(
            ['slug' => $data['slug'] ?: Str::slug($data['name']), 'step' => $step],
            ['category_name' => $data['name'], 'category_id' => 0, 'status' => 1],
        );
    }

    /** First usable translation: the portal language, then English, then anything. */
    protected function pick(?array $text): ?string
    {
        if (! $text) {
            return null;
        }

        foreach ([app()->getLocale(), 'en'] as $lang) {
            if (! empty($text[$lang])) {
                return $text[$lang];
            }
        }

        return collect($text)->first(fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, int>  $counts
     * @return array{ok: bool, errors: array<string, list<string>>, warnings: list<string>, counts: array<string, int>, course_id: int|null}
     */
    protected function report(bool $ok, array $errors, array $warnings = [], array $counts = [], ?int $courseId = null): array
    {
        return ['ok' => $ok, 'errors' => $errors, 'warnings' => $warnings, 'counts' => $counts, 'course_id' => $courseId];
    }
}
