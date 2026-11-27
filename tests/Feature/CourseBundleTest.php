<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Content;
use App\Models\Course;
use App\Models\Media;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use App\Services\Courses\CourseBundle;
use App\Services\Courses\CourseImporter;
use App\Services\MediaService;
use App\Support\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class CourseBundleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Storage::fake('media_private');
        Storage::fake('local');
        Options::set('allowed_file_types', 'jpeg,png,jpg,pdf,zip,mp4,vtt');
    }

    private function media(User $owner, UploadedFile $file): Media
    {
        return app(MediaService::class)->store($file, $owner);
    }

    /** @return array{0: Course, 1: User} a course that uses every kind of file */
    private function richCourse(): array
    {
        $owner = User::factory()->instructor()->create(['email' => 'owner@example.com']);
        $thumb = $this->media($owner, UploadedFile::fake()->image('cover.png', 600, 340));
        $pdf = $this->media($owner, UploadedFile::fake()->create('handbook.pdf', 30, 'application/pdf'));
        $video = $this->media($owner, UploadedFile::fake()->create('intro.mp4', 80, 'video/mp4'));
        $qimg = $this->media($owner, UploadedFile::fake()->image('diagram.png', 300, 200));

        $course = Course::factory()->create(['user_id' => $owner->id, 'title' => 'Field safety', 'thumbnail_id' => $thumb->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Start', 'sort_order' => 1]);
        $lecture = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'Welcome', 'slug' => 'w-'.$course->id, 'text' => '<p>Hi</p>', 'sort_order' => 1, 'status' => 1,
            'video_src' => json_encode(['source' => 'html5', 'html5_video_id' => $video->id])]);
        Attachment::create(['belongs_course_id' => $course->id, 'content_id' => $lecture->id, 'user_id' => $owner->id, 'media_id' => $pdf->id, 'hash_id' => str_repeat('a', 40)]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'quiz', 'title' => 'Check', 'slug' => 'c-'.$course->id, 'sort_order' => 2, 'status' => 1]);
        $bank = QuestionBank::create(['question_bank_title' => 'B', 'quiz_id' => $quiz->id, 'status' => 1]);
        $q = Question::create(['quiz_id' => $quiz->id, 'question_bank_id' => $bank->id, 'title' => 'Which?', 'type' => 'radio', 'score' => 1, 'sort_order' => 1, 'image_id' => $qimg->id]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'A', 'is_correct' => true, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'B', 'is_correct' => false, 'sort_order' => 2]);
        $course->sync_everything();

        return [$course->fresh(), $owner];
    }

    private function zip(Course $course): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bt').'.zip';
        app(CourseBundle::class)->build($course, $path);

        return $path;
    }

    public function test_the_bundle_holds_the_structure_and_every_file(): void
    {
        [$course] = $this->richCourse();
        $path = $this->zip($course);

        $zip = new ZipArchive;
        $zip->open($path);
        $names = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))->all();
        $this->assertContains('course.json', $names);
        $this->assertContains('manifest.json', $names);
        $this->assertCount(4, array_filter($names, fn ($n) => str_starts_with($n, 'assets/')));

        $doc = json_decode($zip->getFromName('course.json'), true);
        $this->assertSame('html5', $doc['sections'][0]['items'][0]['video']['source']);
        $this->assertArrayHasKey('asset', $doc['sections'][0]['items'][0]['video']);
        $this->assertArrayNotHasKey('html5_video_id', $doc['sections'][0]['items'][0]['video']);
        $this->assertNotEmpty($doc['course']['thumbnail']['asset']);
        $zip->close();
        @unlink($path);
    }

    public function test_one_shot_import_creates_a_ready_course_with_its_own_copies_of_the_files(): void
    {
        [$course] = $this->richCourse();
        $path = $this->zip($course);
        $importer = User::factory()->instructor()->create();
        $mediaBefore = Media::count();

        $report = app(CourseImporter::class)->importBundle($path, $importer);

        $this->assertTrue($report['ok'], json_encode($report));
        $this->assertSame(4, $report['counts']['files']);
        $this->assertSame($mediaBefore + 4, Media::count());
        $copy = Course::findOrFail($report['course_id']);

        $this->assertNotNull($copy->thumbnail_id);
        $this->assertNotSame($course->thumbnail_id, $copy->thumbnail_id);
        $this->assertSame($importer->id, Media::find($copy->thumbnail_id)->user_id);

        $lecture = Content::where('course_id', $copy->id)->where('item_type', 'lecture')->firstOrFail();
        $videoId = $lecture->video_info('html5_video_id');
        $this->assertNotNull($videoId);
        $this->assertSame('intro.mp4', Media::find($videoId)->name);
        $this->assertTrue(Storage::disk('media_private')->exists(Media::find($videoId)->slug_ext));

        $attachment = Attachment::where('content_id', $lecture->id)->firstOrFail();
        $this->assertSame('handbook.pdf', Media::find($attachment->media_id)->name);
        $this->assertTrue(Storage::disk('media_private')->exists(Media::find($attachment->media_id)->slug_ext));

        $this->assertNotNull(Question::where('quiz_id', Content::where('course_id', $copy->id)->where('item_type', 'quiz')->value('id'))->value('image_id'));
        $this->assertSame([], glob(storage_path('app/private/bundles/*')) ?: [], 'temporary files are removed');
        @unlink($path);
    }

    public function test_a_dry_run_stores_no_files_and_reports_refused_types_and_missing_files(): void
    {
        [$course, $owner] = $this->richCourse();
        $path = $this->zip($course);

        // add a script-like file and remove one real file from the zip, then fix the document to match
        $zip = new ZipArchive;
        $zip->open($path);
        $doc = json_decode($zip->getFromName('course.json'), true);
        $victim = collect($doc['assets'])->firstWhere('kind', 'video');
        $zip->deleteName($victim['file']);
        $zip->addFromString('assets/a-999-evil.php', '<?php echo 1;');
        $doc['assets'][] = ['key' => 'a-999', 'kind' => 'document', 'filename' => 'evil.php', 'mime' => 'text/x-php', 'bytes' => 13, 'file' => 'assets/a-999-evil.php', 'sha256' => hash('sha256', '<?php echo 1;')];
        $doc['sections'][0]['items'][0]['resources'][] = ['asset' => 'a-999'];
        $zip->addFromString('course.json', json_encode($doc));
        $zip->close();

        $before = [Media::count(), Course::count()];
        $report = app(CourseImporter::class)->importBundle($path, $owner, true);

        $this->assertTrue($report['ok']);
        $this->assertSame($before, [Media::count(), Course::count()]);
        $text = implode(' ', $report['warnings']);
        $this->assertStringContainsString('evil.php', $text);
        $this->assertStringContainsString('could not be imported', $text);

        // the real import keeps going without the refused and missing files
        $real = app(CourseImporter::class)->importBundle($path, $owner);
        $this->assertTrue($real['ok']);
        $this->assertSame(0, Media::where('name', 'evil.php')->count());
        $lecture = Content::where('course_id', $real['course_id'])->where('item_type', 'lecture')->first();
        $this->assertNull($lecture->video_src);   // an uploaded video that is not in the bundle cannot play
        @unlink($path);
    }

    public function test_hostile_archives_are_refused_and_leave_nothing_behind(): void
    {
        [$course, $owner] = $this->richCourse();
        $importer = app(CourseImporter::class);
        $make = function (callable $mutate) use ($course): string {
            $path = $this->zip($course);
            $zip = new ZipArchive;
            $zip->open($path);
            $mutate($zip);
            $zip->close();

            return $path;
        };

        $cases = [
            'path traversal' => fn (ZipArchive $z) => $z->addFromString('../evil.txt', 'x'),
            'unexpected entry' => fn (ZipArchive $z) => $z->addFromString('public/shell.php', '<?php'),
            'nested entry' => fn (ZipArchive $z) => $z->addFromString('assets/sub/file.pdf', 'x'),
            'absolute entry' => fn (ZipArchive $z) => $z->addFromString('/etc/passwd', 'x'),
            'tampered file' => function (ZipArchive $z) {
                $name = collect(range(0, $z->numFiles - 1))->map(fn ($i) => $z->getNameIndex($i))->first(fn ($n) => str_starts_with($n, 'assets/') && str_contains($n, 'handbook'));
                $z->addFromString($name, 'tampered content');
            },
        ];

        foreach ($cases as $label => $mutate) {
            $path = $make($mutate);
            $mediaBefore = Media::count();
            $report = $importer->importBundle($path, $owner);
            $this->assertFalse($report['ok'], $label);
            $this->assertSame($mediaBefore, Media::count(), $label);
            @unlink($path);
        }

        $notZip = tempnam(sys_get_temp_dir(), 'nz');
        file_put_contents($notZip, 'plain text');
        $this->assertFalse($importer->importBundle($notZip, $owner)['ok']);

        config(['lms.bundle.max_mb' => 0]);
        $path = $this->zip($course);
        $this->assertFalse($importer->importBundle($path, $owner)['ok']);   // over the size cap
        $this->assertSame([], glob(storage_path('app/private/bundles/*')) ?: []);
    }

    public function test_duplicate_and_restore_reuse_the_stored_files(): void
    {
        [$course, $owner] = $this->richCourse();
        $mediaBefore = Media::count();

        $this->actingAs($owner)->post(route('studio.duplicate', $course->id))->assertRedirect();

        $this->assertSame($mediaBefore, Media::count());   // nothing copied on disk
        $copy = Course::latest('id')->first();
        $this->assertSame($course->thumbnail_id, $copy->thumbnail_id);
        $this->assertNotNull(Content::where('course_id', $copy->id)->where('item_type', 'lecture')->first()->video_info('html5_video_id'));
    }

    public function test_studio_downloads_the_zip_and_imports_it_through_the_wizard(): void
    {
        [$course, $owner] = $this->richCourse();

        $response = $this->actingAs($owner)->get(route('studio.export', $course->id))->assertOk();
        $this->assertStringContainsString('.summit-course.zip', $response->headers->get('content-disposition'));
        $file = $response->baseResponse->getFile()->getPathname();
        $copyPath = tempnam(sys_get_temp_dir(), 'dl').'.zip';
        copy($file, $copyPath);
        $this->get(route('studio.export', [$course->id, 'format' => 'json']))->assertOk()->assertHeader('content-type', 'application/json');

        $upload = new UploadedFile($copyPath, 'field-safety.summit-course.zip', 'application/zip', null, true);
        $this->post(route('studio.import.preview'), ['file' => $upload])->assertOk()->assertSee(__('ui.studio.preview_ok'))->assertSee(__('ui.studio.count_files'));
        $this->assertSame(1, Course::count());

        $mediaBefore = Media::count();
        $this->post(route('studio.import.confirm'))->assertRedirect();
        $this->assertSame(2, Course::count());
        $this->assertSame($mediaBefore + 4, Media::count());
        $this->post(route('studio.import.confirm'))->assertNotFound();

        $this->post(route('studio.import.preview'), ['file' => UploadedFile::fake()->createWithContent('bad.zip', 'PK-not-really')])->assertOk()->assertSee(__('ui.studio.preview_bad'));
        $this->artisan('course:export', ['course' => (string) $course->id, '--out' => $copyPath])->assertSuccessful();
        $this->artisan('course:import', ['file' => $copyPath, '--dry-run' => true, '--owner' => 'owner@example.com'])->assertSuccessful();
        @unlink($copyPath);
    }
}
