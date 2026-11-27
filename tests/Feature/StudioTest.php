<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\CourseTemplate;
use App\Models\CourseVersion;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use App\Services\Courses\CourseExporter;
use App\Services\Courses\ReadinessChecker;
use App\Services\Courses\StarterTemplates;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    private function course(User $owner, array $state = []): Course
    {
        $course = Course::factory()->create(array_merge(['user_id' => $owner->id, 'title' => 'Safety first', 'status' => 0, 'benefits' => 'Stay safe'], $state));
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Basics', 'sort_order' => 1]);
        Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'Intro', 'slug' => 'intro-'.$course->id, 'text' => '<p>Hello</p>', 'sort_order' => 1, 'status' => 1]);
        $course->sync_everything();

        return $course->fresh();
    }

    public function test_readiness_reports_problems_with_codes(): void
    {
        $owner = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id, 'description' => '', 'short_description' => '', 'benefits' => '']);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Empty', 'sort_order' => 1]);
        $other = Section::create(['course_id' => $course->id, 'section_name' => 'Quiz part', 'sort_order' => 2]);
        Content::create(['course_id' => $course->id, 'section_id' => $other->id, 'item_type' => 'lecture', 'title' => 'Blank', 'slug' => 'blank-a', 'sort_order' => 1, 'status' => 1]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $other->id, 'item_type' => 'quiz', 'title' => 'Check', 'slug' => 'check-a', 'sort_order' => 2, 'status' => 1]);
        $q = Question::create(['quiz_id' => $quiz->id, 'title' => 'Q?', 'type' => 'radio', 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'A', 'is_correct' => false, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'B', 'is_correct' => false, 'sort_order' => 2]);

        $codes = collect(app(ReadinessChecker::class)->check($course))->pluck('code')->all();

        foreach (['no_description', 'no_subtitle', 'no_objectives', 'empty_section', 'empty_lecture', 'question_no_correct'] as $code) {
            $this->assertContains($code, $codes);
        }
        $this->assertFalse(app(ReadinessChecker::class)->isReady(app(ReadinessChecker::class)->check($course)));
        $this->assertSame($section->id, Section::where('section_name', 'Empty')->value('id'));
    }

    public function test_hub_export_duplicate_and_version_restore(): void
    {
        $owner = User::factory()->instructor()->create();
        $course = $this->course($owner);

        $this->actingAs($owner)->get(route('studio.index'))->assertOk()->assertSee('Safety first');
        $this->get(route('studio.course', $course->id))->assertOk()->assertSee(__('ui.studio.readiness'));

        $this->get(route('studio.export', $course->id))->assertOk()->assertHeader('content-disposition');

        $this->post(route('studio.versions.save', $course->id), ['note' => 'before changes'])->assertSessionHasNoErrors();
        $version = CourseVersion::firstOrFail();
        $this->post(route('studio.versions.restore', $version->id))->assertRedirect();
        $this->post(route('studio.duplicate', $course->id))->assertRedirect();

        $this->assertSame(3, Course::count());
        $this->assertSame(0, Course::latest('id')->first()->status);
    }

    public function test_instructors_cannot_touch_other_peoples_courses(): void
    {
        $owner = User::factory()->instructor()->create();
        $intruder = User::factory()->instructor()->create();
        $course = $this->course($owner);

        $this->actingAs($intruder)->get(route('studio.course', $course->id))->assertForbidden();
        $this->get(route('studio.export', $course->id))->assertForbidden();
        $this->post(route('studio.duplicate', $course->id))->assertForbidden();
        $this->post(route('studio.versions.save', $course->id))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('studio.index'))->assertRedirect();
    }

    public function test_import_wizard_previews_then_creates_a_draft(): void
    {
        $owner = User::factory()->instructor()->create();
        $course = $this->course($owner);
        $json = json_encode(app(CourseExporter::class)->export($course));
        $file = UploadedFile::fake()->createWithContent('c.json', $json);

        $this->actingAs($owner)->post(route('studio.import.preview'), ['file' => $file])->assertOk()->assertSee(__('ui.studio.preview_ok'));
        $this->assertSame(1, Course::count());

        $this->post(route('studio.import.confirm'))->assertRedirect();
        $this->assertSame(2, Course::count());
        $this->post(route('studio.import.confirm'))->assertNotFound();   // single use

        $bad = UploadedFile::fake()->createWithContent('bad.json', '{"format":"summit-course","schema_version":"1.0.0"}');
        $this->post(route('studio.import.preview'), ['file' => $bad])->assertOk()->assertSee(__('ui.studio.preview_bad'));
        $this->post(route('studio.import.preview'), ['file' => UploadedFile::fake()->createWithContent('x.json', 'not json')])->assertSessionHasErrors('file');
    }

    public function test_starter_templates_and_template_scopes(): void
    {
        $owner = User::factory()->instructor()->create();
        $this->assertSame(3, app(StarterTemplates::class)->install());
        $this->assertSame(0, app(StarterTemplates::class)->install());

        $template = CourseTemplate::where('name', 'Compliance course')->firstOrFail();
        $this->actingAs($owner)->post(route('studio.templates.use', $template->id))->assertRedirect();
        $made = Course::latest('id')->first();
        $this->assertSame('Compliance course', $made->title);
        $this->assertSame(0, $made->status);
        $this->assertSame(3, $made->sections()->count());

        $this->post(route('studio.template.save', $made->id), ['name' => 'Mine', 'scope' => 'global'])->assertForbidden();
        $this->post(route('studio.template.save', $made->id), ['name' => 'Mine', 'scope' => 'personal'])->assertSessionHasNoErrors();

        $stranger = User::factory()->instructor()->create();
        $this->actingAs($stranger)->post(route('studio.templates.use', CourseTemplate::where('name', 'Mine')->value('id')))->assertNotFound();
    }

    public function test_review_queue_approve_and_send_back(): void
    {
        Access::seed();
        $author = User::factory()->instructor()->create();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $course = $this->course($author);

        // Submitting through the legacy publish form (setting off) puts it in the queue and tells the approvers.
        $this->actingAs($author)->post(route('publish_course', $course->id), ['publish_btn' => 'publish']);
        $this->assertSame(2, $course->fresh()->status);
        $this->assertSame(1, $lnd->unreadNotifications()->count());
        $this->assertDatabaseHas('course_reviews', ['course_id' => $course->id, 'decision' => 'submitted']);

        $this->actingAs($author)->get(route('learning.reviews'))->assertForbidden();
        $this->actingAs($lnd)->get(route('learning.reviews'))->assertOk()->assertSee('Safety first');

        $this->post(route('learning.reviews.reject', $course->id), ['reason' => 'Add a quiz'])->assertSessionHasNoErrors();
        $this->assertSame(0, $course->fresh()->status);
        $this->assertStringContainsString('Add a quiz', json_encode($author->notifications()->first()->data));

        $course->update(['status' => 2]);
        $this->post(route('learning.reviews.approve', $course->id));
        $this->assertSame(1, $course->fresh()->status);
        $this->assertNotNull($course->fresh()->published_at);
        $this->assertSame(3, CourseReview::where('course_id', $course->id)->count());
        $this->post(route('learning.reviews.approve', $course->id))->assertNotFound();   // not pending any more
    }
}
