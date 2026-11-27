<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\Media;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use App\Services\Courses\CourseBundle;
use App\Services\Courses\CourseExporter;
use App\Services\Courses\CourseImporter;
use App\Services\Courses\CourseUpdater;
use App\Services\MediaService;
use App\Support\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Storage::fake('media_private');
        Storage::fake('local');
        Options::set('allowed_file_types', 'jpeg,png,jpg,pdf,zip,mp4');
    }

    /** @return array{0: Course, 1: User, 2: Content, 3: Content} course, owner, lecture, quiz */
    private function course(): array
    {
        $owner = User::factory()->instructor()->create(['email' => 'owner@example.com']);
        $course = Course::factory()->create(['user_id' => $owner->id, 'title' => 'Field safety', 'status' => 1]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Start', 'sort_order' => 1]);
        $lecture = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'Welcome', 'slug' => 'w-'.$course->id, 'text' => '<p>Hi</p>', 'sort_order' => 1, 'status' => 1]);
        $pdf = app(MediaService::class)->store(UploadedFile::fake()->createWithContent('handbook.pdf', '%PDF-1.4 small'), $owner);
        Attachment::create(['belongs_course_id' => $course->id, 'content_id' => $lecture->id, 'user_id' => $owner->id, 'media_id' => $pdf->id, 'hash_id' => str_repeat('b', 40)]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'quiz', 'title' => 'Check', 'slug' => 'c-'.$course->id, 'sort_order' => 2, 'status' => 1]);
        $bank = QuestionBank::create(['question_bank_title' => 'B', 'quiz_id' => $quiz->id, 'status' => 1]);
        $q = Question::create(['quiz_id' => $quiz->id, 'question_bank_id' => $bank->id, 'title' => 'Which?', 'type' => 'radio', 'score' => 1, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'A', 'is_correct' => true, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'B', 'is_correct' => false, 'sort_order' => 2]);
        $course->sync_everything();

        return [$course->fresh(), $owner, $lecture, $quiz];
    }

    private function zip(Course $course): string
    {
        $path = tempnam(sys_get_temp_dir(), 'up').'.zip';
        app(CourseBundle::class)->build($course, $path);

        return $path;
    }

    public function test_an_update_changes_the_same_course_in_place_and_keeps_learner_progress(): void
    {
        [$course, $owner, $lecture, $quiz] = $this->course();
        $learner = User::factory()->create();
        Complete::create(['user_id' => $learner->id, 'course_id' => $course->id, 'content_id' => $lecture->id, 'completed_at' => now()]);
        $path = $this->zip($course);   // the "master" copy

        // the live course drifts: title and text change, a lesson is added that the master does not have
        $course->update(['title' => 'Edited live']);
        $lecture->update(['title' => 'Welcome (old)', 'text' => '<p>Old text</p>']);
        $extra = Content::create(['course_id' => $course->id, 'section_id' => $lecture->section_id, 'item_type' => 'lecture', 'title' => 'Only live', 'slug' => 'ol-'.$course->id, 'sort_order' => 3, 'status' => 1]);
        $mediaBefore = Media::count();
        $coursesBefore = Course::count();

        $report = app(CourseUpdater::class)->updateBundle($path, $owner);

        $this->assertTrue($report['ok'], json_encode($report));
        $this->assertSame($coursesBefore, Course::count());                       // no new course
        $this->assertSame('Field safety', $course->fresh()->title);               // master wins
        $this->assertSame('Welcome', $lecture->fresh()->title);                   // same row, updated in place
        $this->assertSame('<p>Hi</p>', $lecture->fresh()->text);
        $this->assertSame(1, Complete::where('user_id', $learner->id)->where('content_id', $lecture->id)->count());   // progress kept
        $this->assertSame(1, $course->fresh()->status);                           // stays published
        $this->assertSame($mediaBefore, Media::count());                          // identical file: not stored again
        $this->assertSame(1, Attachment::where('content_id', $lecture->id)->count());
        $this->assertNotNull(Content::find($extra->id));                          // not in the file, kept by default
        $this->assertSame(1, $report['counts']['lessons_kept']);
        $this->assertTrue($report['published']);
        $this->assertSame(1, CourseVersion::where('course_id', $course->id)->where('note', 'like', 'Before update%')->count());
        @unlink($path);
    }

    public function test_remove_missing_deletes_lessons_and_questions_that_are_not_in_the_file(): void
    {
        [$course, $owner, $lecture, $quiz] = $this->course();
        $path = $this->zip($course);

        $extra = Content::create(['course_id' => $course->id, 'section_id' => $lecture->section_id, 'item_type' => 'lecture', 'title' => 'Only live', 'slug' => 'ol-'.$course->id, 'sort_order' => 3, 'status' => 1]);
        $learner = User::factory()->create();
        Complete::create(['user_id' => $learner->id, 'course_id' => $course->id, 'content_id' => $extra->id, 'completed_at' => now()]);
        $bankId = QuestionBank::where('quiz_id', $quiz->id)->value('id');
        $stray = Question::create(['quiz_id' => $quiz->id, 'question_bank_id' => $bankId, 'title' => 'Stray', 'type' => 'text', 'score' => 1, 'sort_order' => 2]);

        $preview = app(CourseUpdater::class)->updateBundle($path, $owner, true, true);
        $this->assertTrue($preview['ok']);
        $this->assertSame(1, $preview['counts']['lessons_removed']);
        $this->assertSame(1, $preview['counts']['questions_removed']);
        $this->assertStringContainsString('progress of 1 learner', implode(' ', $preview['warnings']));
        $this->assertNotNull(Content::find($extra->id));   // a preview deletes nothing

        app(CourseUpdater::class)->updateBundle($path, $owner, false, true);
        $this->assertNull(Content::find($extra->id));
        $this->assertNull(Question::find($stray->id));
        $this->assertSame(0, Complete::where('content_id', $extra->id)->count());
        $this->assertNotNull(Content::find($lecture->id));   // what is in the file stays
        @unlink($path);
    }

    public function test_questions_answers_and_files_are_matched_and_changed_files_are_added(): void
    {
        [$course, $owner, $lecture, $quiz] = $this->course();
        $doc = app(CourseExporter::class)->export($course);

        $doc['sections'][0]['items'][1]['question_banks'][0]['questions'][0]['text'] = ['en' => 'Which one is right?'];
        $doc['sections'][0]['items'][1]['question_banks'][0]['questions'][0]['options'][1]['text'] = ['en' => 'B (changed)'];
        $doc['sections'][0]['items'][1]['question_banks'][0]['questions'][] = ['uid' => 'q-new-0001', 'type' => 'radio', 'text' => ['en' => 'A new one'], 'points' => 2, 'options' => [['text' => ['en' => 'Yes'], 'correct' => true], ['text' => ['en' => 'No'], 'correct' => false]]];
        $questionId = Question::where('quiz_id', $quiz->id)->value('id');
        $optionIds = QuestionOption::where('question_id', $questionId)->pluck('id')->all();

        $report = app(CourseUpdater::class)->update($doc, $owner);

        $this->assertTrue($report['ok'], json_encode($report));
        $this->assertSame('Which one is right?', Question::find($questionId)->title);   // same question row
        $this->assertSame($optionIds, QuestionOption::where('question_id', $questionId)->pluck('id')->all());
        $this->assertSame('B (changed)', QuestionOption::where('question_id', $questionId)->orderBy('sort_order')->get()[1]->title);
        $this->assertSame(1, $report['counts']['questions_added']);
        $this->assertSame(2, Question::where('quiz_id', $quiz->id)->count());
    }

    public function test_a_changed_attachment_is_added_beside_the_old_one_and_a_dry_run_changes_nothing(): void
    {
        [$course, $owner, $lecture] = $this->course();

        // a master with a *different* handbook of the same name
        $newPdf = app(MediaService::class)->store(UploadedFile::fake()->createWithContent('handbook.pdf', '%PDF-1.4 '.str_repeat('x', 5000)), $owner);
        $copy = Attachment::first()->replicate();
        $copy->media_id = $newPdf->id;
        $copy->hash_id = str_repeat('c', 40);
        $copy->save();
        $path = $this->zip($course);
        Attachment::whereKey($copy->id)->delete();

        $attachmentsBefore = Attachment::count();
        $mediaBefore = Media::count();
        $preview = app(CourseUpdater::class)->updateBundle($path, $owner, true);
        $this->assertSame([$attachmentsBefore, $mediaBefore], [Attachment::count(), Media::count()]);
        $this->assertSame(1, $preview['counts']['files_added']);
        $this->assertSame(1, $preview['counts']['files_kept']);

        app(CourseUpdater::class)->updateBundle($path, $owner);
        $this->assertSame(2, Attachment::where('content_id', $lecture->id)->count());
        @unlink($path);
    }

    public function test_only_people_who_can_edit_the_course_can_update_it_and_unknown_files_are_refused(): void
    {
        [$course, $owner] = $this->course();
        $doc = app(CourseExporter::class)->export($course);
        $stranger = User::factory()->instructor()->create();

        $denied = app(CourseUpdater::class)->update($doc, $stranger);
        $this->assertFalse($denied['ok']);
        $this->assertArrayHasKey('course.uid', $denied['errors']);
        $this->assertSame('Field safety', $course->fresh()->title);

        $doc['course']['uid'] = 'does-not-exist-at-all';
        $this->assertFalse(app(CourseUpdater::class)->update($doc, $owner)['ok']);

        $admin = User::factory()->admin()->create();
        $doc['course']['uid'] = $course->uid;
        $doc['course']['title'] = ['en' => 'By admin'];
        $this->assertTrue(app(CourseUpdater::class)->update($doc, $admin)['ok']);
        $this->assertSame('By admin', $course->fresh()->title);
    }

    public function test_import_as_new_is_unchanged_and_both_modes_work_in_the_wizard_and_command(): void
    {
        [$course, $owner, $lecture] = $this->course();
        $path = $this->zip($course);
        $this->actingAs($owner);

        $this->get(route('studio.import'))->assertOk()->assertSee(__('ui.studio.from_file'))->assertSee(__('ui.studio.update_title'));

        // as NEW: a second course appears and the original is untouched
        $this->post(route('studio.import.preview'), ['file' => new UploadedFile($path, 'a.zip', 'application/zip', null, true)])->assertOk();
        $this->post(route('studio.import.confirm'))->assertRedirect();
        $this->assertSame(2, Course::count());

        // as UPDATE: no new course, a preview first
        $course->update(['title' => 'Drifted']);
        $this->post(route('studio.update.preview'), ['file' => new UploadedFile($path, 'a.zip', 'application/zip', null, true)])
            ->assertOk()->assertSee(__('ui.studio.update_now'))->assertSee(__('ui.studio.update_live'));
        $this->assertSame('Drifted', $course->fresh()->title);
        $this->post(route('studio.update.confirm'))->assertRedirect(route('studio.course', $course->id));
        $this->assertSame('Field safety', $course->fresh()->title);
        $this->assertSame(2, Course::count());
        $this->post(route('studio.update.confirm'))->assertNotFound();   // single use

        // a file from another course cannot update this one
        $copy = Course::where('id', '!=', $course->id)->first();
        $other = $this->zip($copy);
        $this->post(route('studio.update.preview'), ['file' => new UploadedFile($other, 'b.zip', 'application/zip', null, true)])->assertOk();

        $course->update(['title' => 'Drifted again']);
        $this->artisan('course:import', ['file' => $path, '--update' => true, '--dry-run' => true, '--owner' => 'owner@example.com'])->assertSuccessful();
        $this->assertSame('Drifted again', $course->fresh()->title);
        $this->artisan('course:import', ['file' => $path, '--update' => true, '--owner' => 'owner@example.com'])->assertSuccessful();
        $this->assertSame('Field safety', $course->fresh()->title);

        $this->assertNotNull(app(CourseImporter::class));
        @unlink($path);
        @unlink($other);
    }
}
