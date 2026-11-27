<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Content;
use App\Models\Course;
use App\Models\Department;
use App\Models\LearningItem;
use App\Models\LectureNote;
use App\Models\LectureProgress;
use App\Models\Section;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearnerExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lms.theme' => 'summit']);
    }

    private function course(array $state = []): Course
    {
        $course = Course::factory()->create(array_merge(['status' => 1, 'company' => 'all', 'title' => 'Fire safety'], $state));
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Basics', 'sort_order' => 1]);
        foreach ([1, 2] as $i) {
            Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => "Lesson $i", 'slug' => "lesson-$i-{$course->id}", 'sort_order' => $i, 'status' => 1,
                'video_src' => json_encode(['source' => 'youtube', 'source_youtube' => 'https://www.youtube.com/watch?v=abc'])]);
        }
        $course->sync_everything();

        return $course->fresh();
    }

    public function test_home_shows_due_work_continue_and_recommendations(): void
    {
        $user = User::factory()->create(['name' => 'Rina Akter']);
        $mine = $this->course(['title' => 'Mandatory induction']);
        $other = $this->course(['title' => 'Public speaking']);

        app(AssignmentService::class)->assign(LearningItem::forCourse($mine), 'user', (string) $user->id, now()->addDays(2));
        complete_content($mine->contents()->first(), $user);

        // Home keeps one line about me; the work itself is in My learning
        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('Rina')->assertSee('1 item due');
        $this->actingAs($user)->get(route('enrolled_courses'))->assertOk()
            ->assertSee('Mandatory induction')
            ->assertSee(__('ui.ov.due_in', ['days' => 2]))
            ->assertSee('Public speaking');   // recommended for you
    }

    public function test_my_learning_groups_by_status(): void
    {
        $user = User::factory()->create();
        $a = $this->course(['title' => 'Alpha course']);
        $b = $this->course(['title' => 'Beta course']);
        $user->enrollIn($a);
        $user->enrollIn($b);
        $user->complete_course($b->id);

        $this->actingAs($user)->get(route('enrolled_courses'))->assertOk()
            ->assertSee('Alpha course')->assertSee('Beta course')->assertSee(__('ui.my.transcript'));
    }

    public function test_catalogue_filters_by_mandatory_and_search(): void
    {
        $user = User::factory()->create();
        $m = $this->course(['title' => 'Compliance basics']);
        $this->course(['title' => 'Cooking for fun']);
        app(AssignmentService::class)->assign(LearningItem::forCourse($m), 'user', (string) $user->id);
        $user->notifications()->delete(); // the bell would otherwise mention the course

        $this->actingAs($user)->get(route('courses', ['mandatory' => 1]))->assertOk()->assertSee('Compliance basics')->assertDontSee('Cooking for fun');
        $this->get(route('courses', ['q' => 'Cooking']))->assertOk()->assertSee('Cooking for fun')->assertDontSee('Compliance basics');
    }

    public function test_course_page_offers_enrol_then_continue(): void
    {
        $user = User::factory()->create();
        $course = $this->course();

        $this->actingAs($user)->get(route('course', $course->slug))->assertOk()->assertSee(__('ui.course.enroll'))->assertSee('Lesson 1');

        $user->enrollIn($course);
        $this->get(route('course', $course->slug))->assertOk()->assertSee(__('ui.course.start'));
    }

    public function test_player_saves_resume_position_and_notes_privately(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $course = $this->course();
        $lecture = $course->contents()->first();
        $user->enrollIn($course);
        $other->enrollIn($course);

        $this->actingAs($user)->postJson(route('player_progress', $lecture->id), ['position' => 95, 'duration' => 300])->assertOk();
        $this->postJson(route('player_progress', $lecture->id), ['position' => 120])->assertOk();
        $this->assertSame(1, LectureProgress::count());
        $this->assertSame(120, LectureProgress::first()->position);

        $this->postJson(route('player_note_store', $lecture->id), ['position' => 30, 'body' => '<b>Remember</b> this'])->assertCreated();
        $note = LectureNote::first();
        $this->assertSame('Remember this', $note->body);

        $html = $this->get(route('single_lecture', [$course->slug, $lecture->id]))->assertOk()->getContent();
        $this->assertStringContainsString('Remember this', $html);
        $this->assertStringContainsString('position'.chr(92).'u0022:120', $html);

        $this->actingAs($other)->deleteJson(route('player_note_destroy', $note->id))->assertNotFound();
        $this->assertSame(1, LectureNote::count());
        $this->actingAs($user)->deleteJson(route('player_note_destroy', $note->id))->assertOk();
        $this->assertSame(0, LectureNote::count());
    }

    public function test_player_state_needs_access_to_the_lecture(): void
    {
        $course = $this->course();
        $lecture = $course->contents()->first();

        $this->actingAs(User::factory()->create())
            ->postJson(route('player_progress', $lecture->id), ['position' => 10])->assertForbidden();
    }

    public function test_certificate_is_issued_once_and_can_be_verified_publicly(): void
    {
        $user = User::factory()->create(['name' => 'Karim Uddin']);
        $course = $this->course();
        $user->enrollIn($course);
        foreach ($course->contents as $lesson) {
            complete_content($lesson, $user);
        }
        $user->complete_course($course->id);
        $user->complete_course($course->id);

        $certificate = Certificate::firstOrFail();
        $this->assertSame(1, Certificate::count());
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $certificate->code);
        $this->assertSame('Karim Uddin', $certificate->holder_name);

        auth()->logout();
        $this->get(route('certificate_verify', $certificate->code))->assertOk()->assertSee('Karim Uddin')->assertSee('Fire safety')->assertSee(__('ui.certificate.valid'));
        $this->get(route('certificate_verify', strtolower($certificate->code)))->assertOk();
        $this->get(route('certificate_verify', 'ZZZZ-ZZZZ-ZZZZ'))->assertNotFound()->assertSee(__('ui.certificate.not_found'));

        $certificate->update(['revoked_at' => now()]);
        $this->get(route('certificate_verify', $certificate->code))->assertOk()->assertSee(__('ui.certificate.revoked'));
    }

    public function test_certificate_pdf_and_transcript(): void
    {
        $user = User::factory()->create();
        $course = $this->course();
        $user->enrollIn($course);
        foreach ($course->contents as $lesson) {
            complete_content($lesson, $user);
        }
        $user->complete_course($course->id);

        $this->actingAs($user)->get(route('certificate_download', $course->id))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('enrolled_courses', ['tab' => 'transcript']))->assertOk()->assertSee('Fire safety')->assertSee(Certificate::first()->code);
        $this->get(route('transcript', ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_assignments_by_department_show_up_for_every_member(): void
    {
        $dept = Department::create(['name' => 'Sales']);
        $member = User::factory()->create(['department_id' => $dept->id]);
        $course = $this->course(['title' => 'Sales compliance']);
        app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'department', (string) $dept->id, now()->subDay());

        $this->actingAs($member)->get(route('enrolled_courses'))->assertOk()->assertSee('Sales compliance')->assertSee(__('ui.ov.overdue'));
    }
}
