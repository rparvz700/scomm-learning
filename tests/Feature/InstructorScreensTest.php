<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\AssignmentSubmission;
use App\Models\Attempt;
use App\Models\Content;
use App\Models\Course;
use App\Models\Discussion;
use App\Models\Question;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InstructorScreensTest extends TestCase
{
    use RefreshDatabase;

    private function setUpCourse(): array
    {
        $teacher = User::factory()->instructor()->create(['name' => 'Tina Teacher']);
        $student = User::factory()->create(['name' => 'Sam Student']);
        $course = Course::factory()->create(['user_id' => $teacher->id, 'status' => 1, 'title' => 'Writing well']);
        $course->instructors()->syncWithoutDetaching([$teacher->id => ['added_at' => now()]]);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $assignment = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'assignment', 'title' => 'Essay', 'slug' => 'essay-'.$course->id, 'sort_order' => 1, 'status' => 1, 'options' => json_encode(['total_number' => 10, 'pass_number' => 5])]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'quiz', 'title' => 'Check', 'slug' => 'check-'.$course->id, 'sort_order' => 2, 'status' => 1, 'options' => json_encode(['passing_score' => 50])]);
        $course->sync_everything();
        $student->enrollIn($course);

        return [$teacher, $student, $course->fresh(), $assignment, $quiz];
    }

    public function test_an_assignment_enforces_its_own_file_count_and_size_limits(): void
    {
        [$teacher, $student, $course, $assignment] = $this->setUpCourse();
        $assignment->update(['options' => json_encode(['total_number' => 10, 'pass_number' => 5, 'upload_attachment_limit' => '1', 'upload_attachment_size_limit' => '1'])]);
        $url = route('single_assignment', [$course->slug, $assignment->id]);
        $upload = route('assignment_upload', [$course->slug, $assignment->id]);
        $this->actingAs($student)->post($url)->assertRedirect();

        $this->postJson($upload, ['files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')]])->assertStatus(422);   // one file allowed
        $this->postJson($upload, ['files' => [UploadedFile::fake()->create('big.pdf', 2048, 'application/pdf')]])->assertStatus(422);   // 1 MB allowed
        $id = $this->postJson($upload, ['files' => [UploadedFile::fake()->create('ok.pdf', 500, 'application/pdf')]])->assertOk()->json('files.0.id');
        $this->post($url, ['assignment_text' => 'x', 'assignment_attachments' => [$id, $id + 1]])->assertSessionHasErrors('assignment_attachments');   // two attached files
    }

    public function test_assignment_round_trip_with_a_file_upload_and_grading(): void
    {
        [$teacher, $student, $course, $assignment] = $this->setUpCourse();
        $url = route('single_assignment', [$course->slug, $assignment->id]);

        $this->actingAs($student)->get($url)->assertOk()->assertSee(__('ui.inst.start_assignment'));
        $this->post($url)->assertRedirect();
        $this->get($url)->assertOk()->assertSee(__('ui.inst.submit_assignment'));

        $upload = $this->post(route('assignment_upload', [$course->slug, $assignment->id]), ['files' => [UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')]], ['Accept' => 'application/json'])->assertOk();
        $mediaId = $upload->json('files.0.id');
        $this->assertNotNull($mediaId);

        $this->post($url, ['assignment_text' => '<p>My essay</p>', 'assignment_attachments' => [$mediaId]])->assertRedirect();
        $this->get($url)->assertOk()->assertSee(__('ui.inst.submitted'))->assertSee(__('ui.inst.waiting_review'));
        $submission = AssignmentSubmission::firstOrFail();
        $this->assertSame('submitted', $submission->status);
        $this->assertCount(1, $submission->attachments);

        $this->actingAs($teacher)->get(route('courses_has_assignments'))->assertOk()->assertSee('Writing well');
        $this->get(route('courses_assignments', $course->id))->assertOk()->assertSee('Essay');
        $this->get(route('assignment_submissions', $assignment->id))->assertOk()->assertSee('Sam Student');
        $this->get(route('assignment_submission', $submission->id))->assertOk()->assertSee('My essay');
        $this->post(route('assignment_submission', $submission->id), ['give_numbers' => 8, 'evaluation_notes' => 'Well argued'])->assertSessionHasNoErrors();

        $this->actingAs($student)->get($url)->assertOk()->assertSee(__('ui.quiz.passed'))->assertSee('Well argued');
    }

    public function test_uploads_are_limited_to_learners_who_started_the_assignment(): void
    {
        [, $student, $course, $assignment] = $this->setUpCourse();
        $stranger = User::factory()->create();
        $file = ['files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]];

        $this->actingAs($student)->postJson(route('assignment_upload', [$course->slug, $assignment->id]), $file)->assertForbidden();   // not started
        $this->actingAs($stranger)->postJson(route('assignment_upload', [$course->slug, $assignment->id]), $file)->assertForbidden();   // not enrolled
    }

    public function test_quiz_review_screens_and_grading(): void
    {
        [$teacher, $student, $course, , $quiz] = $this->setUpCourse();
        $q = Question::create(['quiz_id' => $quiz->id, 'title' => 'Explain why', 'type' => 'textarea', 'score' => 5, 'sort_order' => 1]);
        $attempt = Attempt::create(['course_id' => $course->id, 'quiz_id' => $quiz->id, 'user_id' => $student->id, 'status' => 'finished', 'questions_limit' => 1, 'ended_at' => now()]);
        $answer = Answer::create(['quiz_id' => $quiz->id, 'question_id' => $q->id, 'user_id' => $student->id, 'attempt_id' => $attempt->id, 'answer' => 'Because.', 'q_type' => 'textarea', 'q_score' => 5, 'r_score' => 0, 'is_correct' => false]);

        $this->actingAs($student)->get(route('courses_has_quiz'))->assertRedirect();
        $this->actingAs($teacher)->get(route('courses_has_quiz'))->assertOk()->assertSee('Writing well');
        $this->get(route('courses_quizzes', $course->id))->assertOk()->assertSee('Check');
        $this->get(route('quiz_attempts', $quiz->id))->assertOk()->assertSee('Sam Student');
        $this->get(route('attempt_detail', $attempt->id))->assertOk()->assertSee('Because.');
        $this->post(route('attempt_detail', $attempt->id), ['review_btn' => 'review', 'answers' => [$answer->id => ['review_score' => 4, 'is_correct' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame(1, (int) $answer->fresh()->is_correct);
    }

    public function test_discussions_and_enrolment_requests_and_reviews_pages(): void
    {
        [$teacher, $student, $course, $assignment] = $this->setUpCourse();
        $course->update(['require_approval' => true]);
        $pending = User::factory()->create(['name' => 'Pat Pending']);
        $pending->enrollIn($course->fresh());
        Discussion::create(['course_id' => $course->id, 'content_id' => $assignment->id, 'user_id' => $student->id, 'title' => 'How long?', 'message' => 'Word count?', 'replied' => 0]);

        $this->actingAs($teacher)->get(route('instructor_discussions'))->assertOk()->assertSee('How long?');
        $this->get(route('discussion_reply', Discussion::first()->id))->assertOk()->assertSee('Word count?');
        $this->get(route('enrollment_requests'))->assertForbidden();   // approving is L&D's job, see EnrollmentApprovalTest
        $this->get(route('my_courses_reviews'))->assertOk();
        $this->get(route('my_courses'))->assertRedirect(route('studio.index'));
        $this->actingAs($student)->get(route('reviews_i_wrote'))->assertOk();
        $this->get(route('profile', $teacher->id))->assertOk()->assertSee('Tina Teacher')->assertSee('Writing well');
    }
}
