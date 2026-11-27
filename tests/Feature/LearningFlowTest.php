<?php

namespace Tests\Feature;

use App\Mail\EnrolledInCourse;
use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Category;
use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\Discussion;
use App\Models\Enroll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Review;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningFlowTest extends TestCase
{
    use RefreshDatabase;

    private function course(array $state = [], int $lectures = 2): Course
    {
        $course = Course::factory()->create($state);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Part 1', 'sort_order' => 1]);

        foreach (range(1, $lectures) as $i) {
            Content::create([
                'user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
                'title' => "Lecture $i", 'slug' => "lecture-$i-".uniqid(), 'item_type' => 'lecture',
                'status' => 1, 'sort_order' => $i,
            ]);
        }
        $course->sync_everything();

        return $course->fresh();
    }

    private function enroll(User $user, Course $course): void
    {
        Enroll::create(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'success', 'enrolled_at' => now()]);
    }

    public function test_self_enrolment_is_immediate_for_open_courses(): void
    {
        $course = $this->course();
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('course_enroll'), ['course_id' => $course->id])
            ->assertRedirect(route('course', $course->slug))
            ->assertSessionHas('success');

        $this->assertNotNull($student->isEnrolled($course->id));
        $this->assertContains($course->id, $student->fresh()->get_option('enrolled_courses'));
    }

    public function test_enrolment_waits_for_approval_when_the_course_requires_it(): void
    {
        $course = $this->course(['require_approval' => true]);
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('course_enroll'), ['course_id' => $course->id])->assertRedirect();

        $this->assertNull($student->isEnrolled($course->id));
        $this->assertNotNull($student->isEnrollPending($course->id));
        $this->actingAs($student)->get(route('course', $course->slug))->assertOk()->assertSee(__('ui.course.pending'));
    }

    public function test_enrolling_twice_does_not_create_duplicates(): void
    {
        $course = $this->course();
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('course_enroll'), ['course_id' => $course->id]);
        $this->actingAs($student)->post(route('course_enroll'), ['course_id' => $course->id])->assertSessionHas('error');

        $this->assertSame(1, Enroll::where('user_id', $student->id)->count());
    }

    public function test_draft_courses_cannot_be_enrolled_in(): void
    {
        $draft = Course::factory()->draft()->create();

        $this->actingAs(User::factory()->create())->post(route('course_enroll'), ['course_id' => $draft->id])->assertForbidden();
    }

    public function test_completing_lectures_tracks_progress_and_moves_to_the_next_item(): void
    {
        $course = $this->course();
        $student = User::factory()->create();
        $this->enroll($student, $course);
        [$first, $second] = $course->lectures()->orderBy('sort_order')->get()->all();

        $this->actingAs($student)->post(route('content_complete', $first->id))
            ->assertRedirect(route('single_lecture', [$course->slug, $second->id]));

        $this->assertSame(50, $course->fresh()->completed_percent($student));

        $this->actingAs($student)->post(route('content_complete', $second->id));
        $this->assertSame(100, $course->fresh()->completed_percent($student));

        // Completing the same item again does not add progress rows.
        $this->actingAs($student)->post(route('content_complete', $second->id));
        $this->assertSame(2, Complete::where('user_id', $student->id)->count());
    }

    public function test_students_cannot_complete_content_of_courses_they_cannot_access(): void
    {
        $course = $this->course();
        $lecture = $course->lectures()->first();

        $this->actingAs(User::factory()->create())->post(route('content_complete', $lecture->id))->assertForbidden();
        $this->assertDatabaseCount('completes', 0);
    }

    public function test_reviews_require_enrolment_and_keep_the_course_rating_in_sync(): void
    {
        $course = $this->course();
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('save_review', $course->id), ['rating_value' => 5, 'review' => 'Great'])->assertForbidden();

        $this->enroll($student, $course);
        $this->actingAs($student)->post(route('save_review', $course->id), ['rating_value' => 4, 'review' => '<b>Good</b><script>x</script>'])->assertRedirect();
        $this->actingAs($student)->post(route('save_review', $course->id), ['rating_value' => 5, 'review' => 'Great'])->assertRedirect();

        $this->assertSame(1, Review::where('course_id', $course->id)->count()); // updated, not duplicated
        $course->refresh();
        $this->assertSame(1, $course->rating_count);
        $this->assertEquals(5.0, (float) $course->rating_value);

        $this->actingAs($student)->post(route('save_review', $course->id), ['rating_value' => 9])->assertSessionHasErrors('rating_value');
    }

    public function test_questions_can_only_be_asked_about_accessible_lectures_and_are_sanitised(): void
    {
        $course = $this->course();
        $lecture = $course->lectures()->first();
        $student = User::factory()->create();

        $payload = ['content_id' => $lecture->id, 'title' => 'Help?', 'message' => 'Hi <script>alert(1)</script>there'];

        $this->actingAs($student)->post(route('ask_question'), $payload)->assertForbidden();

        $this->enroll($student, $course);
        $this->actingAs($student)->post(route('ask_question'), $payload)->assertRedirect();

        $discussion = Discussion::firstOrFail();
        $this->assertStringNotContainsString('<script', $discussion->message);

        // Only the course team may answer from the dashboard.
        $this->actingAs(User::factory()->instructor()->create())->get(route('discussion_reply', $discussion->id))->assertForbidden();
        $this->actingAs($course->author)->get(route('discussion_reply', $discussion->id))->assertOk();
        $this->actingAs($course->author)->post(route('discussion_reply', $discussion->id), ['message' => 'Sure'])->assertRedirect();
        $this->assertTrue((bool) $discussion->fresh()->replied);
    }

    public function test_wishlist_toggle(): void
    {
        $course = $this->course();
        $student = User::factory()->create();

        $this->actingAs($student)->postJson(route('update_wish_list'), ['course_id' => $course->id])->assertJson(['state' => 'added']);
        $this->actingAs($student)->postJson(route('update_wish_list'), ['course_id' => $course->id])->assertJson(['state' => 'removed']);
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_company_filter_limits_the_catalogue(): void
    {
        $mine = $this->course(['company' => 'scomm', 'title' => 'Course for scomm people']);
        $theirs = $this->course(['company' => 'stl', 'title' => 'Course for stl people']);
        $everyone = $this->course(['company' => 'all', 'title' => 'Course for everyone']);

        $this->actingAs(User::factory()->create(['company_name' => 'scomm']))->get(route('courses'))
            ->assertOk()
            ->assertSee($mine->title)
            ->assertSee($everyone->title)
            ->assertDontSee($theirs->title);
    }

    public function test_catalogue_search_and_filters_do_not_break(): void
    {
        $this->course(['title' => 'Searchable course']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('courses', ['q' => 'Searchable', 'sort' => 'highest-rated', 'level' => [0, 1], 'video_duration' => '0_2']))
            ->assertOk()->assertSee('Searchable course');
        $this->actingAs($user)->get(route('courses', ['q' => '%_%']))->assertOk();
        $this->actingAs($user)->get(route('courses', ['sort' => 'price-low-to-high']))->assertSessionHasErrors('sort');
    }

    public function test_quiz_attempt_is_graded_server_side(): void
    {
        $course = $this->course();
        $section = $course->sections()->first();
        $quiz = Content::create([
            'user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
            'title' => 'Quiz', 'slug' => 'quiz-'.uniqid(), 'item_type' => 'quiz', 'status' => 1, 'sort_order' => 9,
            'options' => json_encode(['time_limit' => 10, 'questions_limit' => 2, 'passing_score' => 50]),
        ]);

        $correct = [];
        foreach ([1, 2] as $n) {
            $question = Question::create(['quiz_id' => $quiz->id, 'title' => "Q$n", 'type' => 'radio', 'score' => 5, 'sort_order' => $n]);
            $good = QuestionOption::create(['question_id' => $question->id, 'title' => 'right', 'is_correct' => 1, 'sort_order' => 1]);
            QuestionOption::create(['question_id' => $question->id, 'title' => 'wrong', 'is_correct' => 0, 'sort_order' => 2]);
            $correct[$question->id] = $good->id;
        }

        $student = User::factory()->create();
        $this->actingAs($student);

        // Not enrolled yet.
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertForbidden();

        $this->enroll($student, $course);
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertOk()->assertJson(['success' => 1]);
        $attempt = Attempt::firstOrFail();
        $this->assertSame('10:00', $attempt->time_remaining);

        $this->get(route('quiz_attempt_url', $quiz->id))->assertOk();

        $ids = array_keys($correct);
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$ids[0] => (string) $correct[$ids[0]]]])->assertJson(['is_correct' => 1]);
        // Answering the same question twice is ignored.
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$ids[0] => 'whatever']]);
        $this->assertSame(1, Answer::where('attempt_id', $attempt->id)->count());

        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$ids[1] => '999999']])->assertJson(['is_correct' => 0]);

        // Every question answered: the next visit closes the attempt and shows the result.
        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect();

        $attempt->refresh();
        $this->assertSame('finished', $attempt->status);
        $this->assertEquals(5.0, (float) $attempt->earned_scores);
        $this->assertEquals(50, (int) $attempt->earned_percent);
        $this->assertTrue((bool) $attempt->passed);

        // A finished attempt accepts no more answers.
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$ids[0] => 'x']])->assertForbidden();
    }

    public function test_instructor_course_authoring_flow(): void
    {
        $instructor = User::factory()->instructor()->create();
        $category = Category::create(['category_name' => 'Cat', 'slug' => 'cat', 'category_id' => 0, 'step' => 0]);
        $topic = Category::create(['category_name' => 'Topic', 'slug' => 'topic', 'category_id' => $category->id, 'step' => 1]);
        $this->actingAs($instructor);

        $this->post(route('create_course'), ['title' => 'New course', 'category_id' => $category->id, 'topic_id' => $topic->id])->assertRedirect();
        $course = Course::firstOrFail();
        $this->assertTrue($course->instructors->contains($instructor));

        $this->post(route('new_section', $course->id), ['section_name' => 'Section A'])->assertRedirect(route('edit_course_curriculum', $course->id));
        $section = Section::firstOrFail();

        $this->postJson(route('new_lecture', $course->id), ['title' => 'First lecture', 'section_id' => $section->id])
            ->assertJson(['success' => true]);
        $this->assertSame(1, $course->fresh()->total_lectures);

        // A section id from another course is refused (no cross-course injection).
        $other = Course::factory()->create();
        $foreignSection = Section::create(['course_id' => $other->id, 'section_name' => 'Foreign', 'sort_order' => 1]);
        $this->postJson(route('new_lecture', $course->id), ['title' => 'x', 'section_id' => $foreignSection->id])
            ->assertJson(['success' => false]);

        $this->get(route('edit_course_curriculum', $course->id))->assertRedirect(route('studio.outline', $course->id));
        $this->get(route('studio.outline', $course->id))->assertOk()->assertSee('Section A');
        $this->get(route('edit_course_enrollment', $course->id))->assertOk();
        $this->get(route('edit_course_drip', $course->id))->assertOk();
        $this->get(route('publish_course', $course->id))->assertOk();

        $this->post(route('edit_course_enrollment', $course->id), ['require_approval' => 1])->assertRedirect();
        $this->assertTrue($course->fresh()->require_approval);

        // Without the admin setting an instructor publishes into the approval queue.
        $this->post(route('publish_course', $course->id), ['publish_btn' => 'publish']);
        $this->assertSame(2, $course->fresh()->status);

        $item = Content::firstOrFail();
        $this->postJson(route('delete_item'), ['item_id' => $item->id])->assertJson(['success' => true]);
        $this->assertSame(0, $course->fresh()->total_lectures);
    }

    public function test_bulk_enrolment_by_email_enrols_and_mails_users(): void
    {
        \Mail::fake();
        $course = $this->course();
        $known = User::factory()->create(['email' => 'known@example.com']);
        $category = Category::create(['category_name' => 'Cat', 'slug' => 'cat', 'category_id' => 0, 'step' => 0]);

        $this->actingAs($course->author)->post(route('edit_course_information', $course->id), [
            'title' => $course->title,
            'category_id' => $category->id,
            'topic_id' => $category->id,
            'email' => ['known@example.com', 'unknown@example.com'],
        ])->assertRedirect();

        $this->assertNotNull($known->isEnrolled($course->id));
        \Mail::assertQueued(EnrolledInCourse::class, 1);
    }

    public function test_deleting_a_course_removes_everything_that_belongs_to_it(): void
    {
        $course = $this->course();
        $student = User::factory()->create();
        $this->enroll($student, $course);
        $this->actingAs($student)->post(route('content_complete', $course->lectures()->first()->id));

        $course->delete_and_sync();

        foreach (['courses', 'sections', 'contents', 'enrolls', 'completes', 'course_user'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
