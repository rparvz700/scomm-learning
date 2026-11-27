<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use App\Services\Courses\CourseExporter;
use App\Services\Courses\CourseImporter;
use App\Services\Courses\CourseSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseExchangeTest extends TestCase
{
    use RefreshDatabase;

    private function sampleCourse(): Course
    {
        $owner = User::factory()->instructor()->create(['email' => 'owner@example.com']);
        $course = Course::factory()->create(['user_id' => $owner->id, 'title' => 'Code of Conduct', 'benefits' => "Know our values\nReport concerns", 'company' => 'scomm']);

        $s1 = Section::create(['course_id' => $course->id, 'section_name' => 'Start', 'sort_order' => 1]);
        $s2 = Section::create(['course_id' => $course->id, 'section_name' => 'Check', 'sort_order' => 2]);

        Content::create(['course_id' => $course->id, 'section_id' => $s1->id, 'item_type' => 'lecture', 'title' => 'Welcome', 'slug' => 'welcome-x', 'text' => '<p>Hi</p>', 'video_src' => json_encode(['source' => 'youtube', 'video_id' => 'abc']), 'sort_order' => 1, 'status' => 1, 'is_preview' => true]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $s2->id, 'item_type' => 'quiz', 'title' => 'Values quiz', 'slug' => 'values-quiz-x', 'options' => json_encode(['attempts_allowed' => 2]), 'quiz_gradable' => true, 'sort_order' => 1, 'status' => 1]);
        $bank = QuestionBank::create(['question_bank_title' => 'Values', 'quiz_id' => $quiz->id, 'status' => 1]);
        $q = Question::create(['quiz_id' => $quiz->id, 'question_bank_id' => $bank->id, 'title' => 'Which matches our values?', 'type' => 'radio', 'score' => 2, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'Report it', 'is_correct' => true, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'Ignore it', 'is_correct' => false, 'sort_order' => 2]);
        $course->sync_everything();

        return $course->fresh();
    }

    /** Everything that must survive a round trip: ids, timestamps and slugs are allowed to differ. */
    private function normalise(array $doc): array
    {
        $strip = function (&$node) use (&$strip) {
            if (! is_array($node)) {
                return;
            }
            foreach (['uid', 'slug', 'exported_at', 'exported_from'] as $k) {
                unset($node[$k]);
            }
            foreach ($node as &$child) {
                $strip($child);
            }
        };
        unset($doc['course']['instructors']);
        $strip($doc);

        return $doc;
    }

    public function test_every_record_gets_a_uid(): void
    {
        $course = $this->sampleCourse();

        $this->assertNotNull($course->uid);
        $this->assertNotNull(Section::first()->uid);
        $this->assertNotNull(Content::first()->uid);
        $this->assertNotNull(QuestionOption::first()->uid);
    }

    public function test_export_is_valid_against_the_schema_and_has_no_learner_data(): void
    {
        $doc = app(CourseExporter::class)->export($this->sampleCourse());

        $this->assertSame([], app(CourseSchema::class)->validate($doc));
        $this->assertSame('summit-course', $doc['format']);
        $this->assertSame(['Know our values', 'Report concerns'], $doc['course']['learning_objectives']);
        $this->assertSame('quiz', $doc['sections'][1]['items'][0]['type']);
        $this->assertTrue($doc['sections'][1]['items'][0]['question_banks'][0]['questions'][0]['options'][0]['correct']);
        $this->assertStringNotContainsString('password', json_encode($doc));
    }

    public function test_round_trip_export_import_export_is_identical(): void
    {
        $course = $this->sampleCourse();
        $admin = User::factory()->admin()->create();
        $first = app(CourseExporter::class)->export($course);

        $report = app(CourseImporter::class)->import($first, $admin);

        $this->assertTrue($report['ok'], json_encode($report['errors']));
        $this->assertSame(['sections' => 2, 'lectures' => 1, 'assignments' => 0, 'quizzes' => 1, 'questions' => 1], $report['counts']);

        $copy = Course::findOrFail($report['course_id']);
        $this->assertNotSame($course->uid, $copy->uid);
        $this->assertNotSame($course->slug, $copy->slug);
        $this->assertSame(0, (int) $copy->status, 'imports are always drafts');
        $this->assertSame($admin->id, $copy->user_id);

        $second = app(CourseExporter::class)->export($copy);
        $this->assertEquals($this->normalise($first), $this->normalise($second));
        $this->assertDatabaseHas('course_versions', ['course_id' => $copy->id]);
    }

    public function test_dry_run_changes_nothing(): void
    {
        $doc = app(CourseExporter::class)->export($this->sampleCourse());
        $before = [Course::count(), Content::count(), Question::count()];

        $report = app(CourseImporter::class)->import($doc, User::factory()->admin()->create(), true);

        $this->assertTrue($report['ok']);
        $this->assertSame(1, $report['counts']['quizzes']);
        $this->assertSame($before, [Course::count(), Content::count(), Question::count()]);
        $this->assertDatabaseHas('import_jobs', ['status' => 'previewed']);
    }

    public function test_invalid_documents_are_rejected_with_a_path(): void
    {
        $doc = app(CourseExporter::class)->export($this->sampleCourse());
        unset($doc['sections'][0]['items'][0]['type']);

        $report = app(CourseImporter::class)->import($doc, User::factory()->admin()->create());

        $this->assertFalse($report['ok']);
        $this->assertNotEmpty(array_filter(array_keys($report['errors']), fn ($p) => str_starts_with($p, 'sections[0].items[0]')));

        $this->assertArrayHasKey('format', app(CourseSchema::class)->validate(['format' => 'something-else']));
        $this->assertArrayHasKey('schema_version', app(CourseSchema::class)->validate(['format' => 'summit-course', 'schema_version' => '2.0.0']));
    }

    public function test_commands_export_and_import_files(): void
    {
        $course = $this->sampleCourse();
        User::factory()->admin()->create();
        $file = tempnam(sys_get_temp_dir(), 'crs').'.json';

        $this->artisan('course:export', ['course' => (string) $course->id, '--out' => $file])->assertSuccessful();
        $this->assertFileExists($file);

        $this->artisan('course:import', ['file' => $file, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(1, Course::count());

        $this->artisan('course:import', ['file' => $file])->assertSuccessful();
        $this->assertSame(2, Course::count());
        @unlink($file);
    }
}
