<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Post;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummitLearnerScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lms.theme' => 'summit']);
    }

    /** @return array{0: Course, 1: Content, 2: Question} */
    private function quizCourse(): array
    {
        $course = Course::factory()->create(['status' => 1, 'company' => 'all']);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $quiz = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'quiz', 'title' => 'Values quiz', 'slug' => 'vq-'.$course->id, 'sort_order' => 1, 'status' => 1,
            'options' => json_encode(['time_limit' => 10, 'questions_limit' => 1, 'passing_score' => 50]), 'quiz_gradable' => true]);
        $bank = QuestionBank::create(['question_bank_title' => 'B', 'quiz_id' => $quiz->id, 'status' => 1]);
        $q = Question::create(['quiz_id' => $quiz->id, 'question_bank_id' => $bank->id, 'title' => 'Pick the right one', 'type' => 'radio', 'score' => 1, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'Right answer', 'is_correct' => true, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $q->id, 'title' => 'Wrong answer', 'is_correct' => false, 'sort_order' => 2]);
        $course->sync_everything();

        return [$course, $quiz, $q];
    }

    public function test_quiz_flow_never_sends_the_correct_answers_to_the_browser(): void
    {
        [$course, $quiz, $q] = $this->quizCourse();
        $user = User::factory()->create();
        $user->enrollIn($course);

        $this->actingAs($user)->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk()->assertSee(__('ui.quiz.start'));
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertJson(['success' => 1]);

        $page = $this->get(route('quiz_attempt_url', $quiz->id))->assertOk()->assertSee('Pick the right one')->assertSee('Wrong answer')->assertSee('role="timer"', false)->assertSee('10:00');   // the quiz has a 10 minute limit: the clock shows it
        $this->assertStringNotContainsString('is_correct', $page->getContent());
        $this->assertStringNotContainsString('raihan', $page->getContent());

        $right = QuestionOption::where('is_correct', true)->value('id');
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$q->id => (string) $right]])->assertOk()->assertJson(['success' => 1, 'is_correct' => 1]);

        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect(route('single_quiz', [$course->slug, $quiz->id]));   // finishing sends you to the quiz page by course slug, not id
        $this->assertSame(route('single_quiz', [$course->slug, $quiz->id]), $quiz->url);
        $this->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk()->assertSee(__('ui.quiz.passed'))->assertSee('Right answer')->assertSee('0:0')->assertSee(__('ui.player.back_to_course'));   // last lesson: a way back out   // time taken in minutes:seconds, not a bare 0
        $this->get(route('my_quiz_attempts'))->assertOk()->assertSee('Values quiz');
    }

    public function test_correct_answers_are_shown_only_as_the_quiz_allows(): void
    {
        [$course, $quiz, $q] = $this->quizCourse();
        $user = User::factory()->create();
        $user->enrollIn($course);
        $wrong = QuestionOption::where('is_correct', false)->value('id');
        $this->actingAs($user)->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertJson(['success' => 1]);
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$q->id => (string) $wrong]])->assertOk();
        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect();   // finishes the attempt (answered all, failed)
        $page = fn () => $this->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk();
        $set = function (string $mode) use ($quiz) {
            $opts = json_decode((string) $quiz->fresh()->options, true);
            $opts['show_answers'] = $mode;
            $opts['max_attempts'] = 2;
            $quiz->update(['options' => json_encode($opts)]);
        };

        $set('never');
        $page()->assertDontSee(__('ui.quiz.right_answer'))->assertDontSee(__('ui.quiz.incorrect'));
        $set('after_finish');
        $page()->assertSee(__('ui.quiz.right_answer'))->assertSee(__('ui.quiz.incorrect'))->assertSee('Right answer');
        $set('after_pass_or_last');
        $page()->assertDontSee(__('ui.quiz.right_answer'))->assertSee(__('ui.quiz.answers_later'));   // failed, one attempt left
        $opts = json_decode((string) $quiz->fresh()->options, true);
        $opts['max_attempts'] = 1;
        $quiz->update(['options' => json_encode($opts)]);
        $page()->assertSee(__('ui.quiz.right_answer'));   // no attempts left: shown
    }

    public function test_the_quiz_result_leads_on_to_the_next_lesson(): void
    {
        [$course, $quiz, $q] = $this->quizCourse();
        $next = Content::create(['course_id' => $course->id, 'section_id' => $quiz->section_id, 'item_type' => 'lecture', 'title' => 'After the quiz', 'slug' => 'aq-'.$course->id, 'sort_order' => 2, 'status' => 1]);
        $user = User::factory()->create();
        $user->enrollIn($course);
        $this->actingAs($user)->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertJson(['success' => 1]);
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$q->id => (string) QuestionOption::where('is_correct', true)->value('id')]])->assertOk();
        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect();

        $this->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk()
            ->assertSee(__('ui.quiz.go_on'))->assertSee(__('ui.quiz.next_lesson'))->assertSee('After the quiz')->assertSee(__('ui.course.lecture'))
            ->assertSee(route('single_lecture', [$course->slug, $next->id]), false);
    }

    public function test_answers_can_be_shown_after_every_question(): void
    {
        [$course, $quiz, $q] = $this->quizCourse();
        $user = User::factory()->create();
        $user->enrollIn($course);
        $right = QuestionOption::where('is_correct', true)->value('id');
        $wrong = QuestionOption::where('is_correct', false)->value('id');

        // off: the answer response carries no hint about what is right
        $this->actingAs($user)->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertJson(['success' => 1]);
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$q->id => (string) $wrong]])->assertOk()->assertJsonPath('feedback', null);
        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect();

        // on: the response says whether it was right and which option is
        $opts = json_decode((string) $quiz->fresh()->options, true);
        $quiz->update(['options' => json_encode($opts + ['show_answers' => 'after_each', 'max_attempts' => 2])]);
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertJson(['success' => 1]);
        $this->get(route('quiz_attempt_url', $quiz->id))->assertOk()->assertSee(__('ui.quiz.fb_right'));
        $this->postJson(route('quiz_attempt_url', $quiz->id), ['questions' => [$q->id => (string) $wrong]])->assertOk()
            ->assertJsonPath('feedback.correct', false)->assertJsonPath('feedback.correct_ids', [$right]);
        $this->get(route('quiz_attempt_url', $quiz->id))->assertRedirect();
        $this->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk()->assertSee(__('ui.quiz.right_answer'));   // and it is on the result page too
    }

    public function test_an_instructor_can_review_an_attempt_of_a_deleted_learner(): void
    {
        [$course, $quiz] = $this->quizCourse();
        $admin = User::factory()->create(['user_type' => User::ROLE_ADMIN]);
        $attempt = Attempt::create(['course_id' => $course->id, 'quiz_id' => $quiz->id, 'user_id' => null, 'status' => 'finished', 'questions_limit' => 1, 'total_answered' => 1, 'total_scores' => 1, 'ended_at' => now()]);

        $this->actingAs($admin)->get(route('quiz_attempts', $quiz->id))->assertOk()->assertSee(__('ui.common.deleted_user'));
        $this->actingAs($admin)->get(route('attempt_detail', $attempt->id))->assertOk()->assertSee(__('ui.common.deleted_user'));
    }

    public function test_the_old_new_section_page_leads_to_the_studio(): void
    {
        [$course] = $this->quizCourse();
        $admin = User::factory()->create(['user_type' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('new_section', $course->id))->assertRedirect(route('studio.outline', $course->id));
    }

    public function test_unenrolled_visitors_cannot_start_or_attempt(): void
    {
        [$course, $quiz] = $this->quizCourse();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk()->assertSee(__('ui.course.enroll'));
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertForbidden();
        $this->get(route('quiz_attempt_url', $quiz->id))->assertNotFound();
    }

    public function test_settings_password_and_cms_pages_render_in_summit(): void
    {
        $user = User::factory()->create(['name' => 'Rina Akter']);
        Post::create(['title' => 'Privacy policy', 'slug' => 'privacy-policy', 'type' => 'page', 'status' => 1, 'post_content' => '<p>We respect your privacy.</p><script>x()</script>', 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('profile_settings'))->assertOk()->assertSee('Rina Akter');
        $this->post(route('profile_settings'), ['name' => 'Rina A.', 'city' => 'Dhaka'])->assertSessionHasNoErrors();
        $this->assertSame('Rina A.', $user->fresh()->name);
        $this->get(route('profile_reset_password'))->assertOk();
        $this->get(route('post', 'privacy-policy'))->assertOk()->assertSee('We respect your privacy.')->assertDontSee('x()');
    }

    public function test_old_topic_and_wishlist_links_land_on_the_new_screens(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('categories'))->assertRedirect(route('courses'));
        $this->get(route('wishlist'))->assertRedirect(route('enrolled_courses'));
        $category = Category::create(['category_name' => 'Compliance', 'slug' => 'compliance', 'category_id' => 0, 'step' => 0, 'status' => 1]);
        $this->get(route('category_view', 'compliance'))->assertRedirect(route('courses', ['category' => $category->id]));
    }
}
