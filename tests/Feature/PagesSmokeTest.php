<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\Post;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every page of every role renders without a server error. */
class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Content $lecture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->create(['is_featured' => 1, 'is_popular' => 1, 'featured_at' => now(), 'popular_added_at' => now()]);
        $section = Section::create(['course_id' => $this->course->id, 'section_name' => 'Intro', 'sort_order' => 1]);
        $this->lecture = Content::create([
            'user_id' => $this->course->user_id, 'course_id' => $this->course->id, 'section_id' => $section->id,
            'title' => 'Lecture', 'slug' => 'lecture-x', 'item_type' => 'lecture', 'status' => 1, 'sort_order' => 1, 'is_preview' => 1,
        ]);
        Content::create([
            'user_id' => $this->course->user_id, 'course_id' => $this->course->id, 'section_id' => $section->id,
            'title' => 'Homework', 'slug' => 'homework', 'item_type' => 'assignment', 'status' => 1, 'sort_order' => 2,
            'options' => json_encode(['total_number' => 10]),
        ]);
        Content::create([
            'user_id' => $this->course->user_id, 'course_id' => $this->course->id, 'section_id' => $section->id,
            'title' => 'Final quiz', 'slug' => 'final-quiz', 'item_type' => 'quiz', 'status' => 1, 'sort_order' => 3,
            'options' => json_encode(['time_limit' => 5, 'questions_limit' => 1, 'passing_score' => 50]),
        ]);
        $this->course->sync_everything();

        $cat = Category::create(['category_name' => 'Compliance', 'slug' => 'compliance', 'category_id' => 0, 'step' => 0, 'status' => 1]);
        $this->course->update(['parent_category_id' => 0, 'second_category_id' => $cat->id, 'category_id' => $cat->id]);
        Post::create(['title' => 'Privacy', 'slug' => 'privacy', 'post_content' => '<p>Policy</p>', 'type' => 'page', 'status' => 1]);
        Post::create(['title' => 'News', 'slug' => 'news', 'post_content' => '<p>News</p>', 'type' => 'post', 'status' => 1, 'user_id' => $this->course->user_id]);
    }

    private function assertRenders(string $url): void
    {
        $response = $this->get($url);
        $this->assertLessThan(500, $response->getStatusCode(), "{$url} => {$response->getStatusCode()}\n".($response->exception?->getMessage()));
        $this->assertNotSame(404, $response->getStatusCode(), "{$url} not found");
    }

    public function test_student_pages(): void
    {
        $student = User::factory()->create();
        Enroll::create(['course_id' => $this->course->id, 'user_id' => $student->id, 'status' => 'success', 'enrolled_at' => now()]);
        $this->actingAs($student);

        foreach (['/', '/courses', '/featured-courses', '/popular-courses', '/topics', '/topics/compliance', '/dashboard',
            '/dashboard/enrolled-courses', '/dashboard/wishlist', '/dashboard/reviews-i-wrote', '/dashboard/my-quiz-attempts',
            '/dashboard/settings', '/dashboard/settings/reset-password', '/blog', '/privacy', '/news',
            '/courses/'.$this->course->slug,
            '/courses/'.$this->course->slug.'/lecture/'.$this->lecture->id,
            '/courses/'.$this->course->slug.'/assignment/'.$this->course->assignments()->first()->id,
            '/courses/'.$this->course->slug.'/quiz/'.$this->course->quizzes()->first()->id] as $url) {
            $this->assertRenders($url);
        }
    }

    public function test_instructor_pages(): void
    {
        $this->actingAs($this->course->author);
        $id = $this->course->id;
        $quiz = $this->course->quizzes()->first();
        $assignment = $this->course->assignments()->first();

        foreach (['/dashboard', '/dashboard/courses/new', "/dashboard/courses/{$id}/information", "/dashboard/courses/{$id}/curriculum",
            "/dashboard/courses/{$id}/curriculum/new-section", "/dashboard/courses/{$id}/enrollment", "/dashboard/courses/{$id}/drip",
            "/dashboard/courses/{$id}/publish", '/dashboard/my-courses', '/dashboard/my-courses-reviews',
            '/dashboard/courses-has-quiz', "/dashboard/courses-has-quiz/quizzes/{$id}", "/dashboard/courses-has-quiz/attempts/{$quiz->id}",
            '/dashboard/assignments', "/dashboard/assignments/course/{$id}", "/dashboard/assignments/submissions/{$assignment->id}",
            '/dashboard/discussions'] as $url) {
            $this->assertRenders($url);
        }

        // The ajax editors the curriculum builder opens.
        foreach ([$this->lecture, $assignment, $quiz] as $item) {
            $this->postJson(route('edit_item_form'), ['item_id' => $item->id])->assertOk()->assertJson(['success' => true]);
        }
        $this->postJson(route('load_contents'), ['section_id' => $this->lecture->section_id])->assertOk();
        $this->postJson(route('load_questions'), ['quiz_id' => $quiz->id])->assertOk();
        $this->postJson(route('load_question_banks'), ['quiz_id' => $quiz->id])->assertOk();
        $this->getJson(route('load_filemanager'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    public function test_admin_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['/admin', '/manage/content/cms', '/manage/content/cms/post/create', '/manage/content/cms/page', '/manage/content/cms/page/create', '/manage/content/media_manager',
            '/manage/content/categories', '/manage/content/categories/create', '/manage/content/courses', '/admin/settings/general', '/admin/settings/lms-settings',
            '/admin/users', '/admin/users/create', '/admin/account/change-password'] as $url) {
            $this->assertRenders($url);
        }

        $this->assertRenders('/manage/content/cms/post/edit/'.Post::where('type', 'post')->value('id'));
        $this->assertRenders('/manage/content/cms/page/edit/'.Post::where('type', 'page')->value('id'));
        $this->assertRenders('/manage/content/categories/edit/'.Category::value('id'));
    }

    public function test_admin_user_management(): void
    {
        $admin = User::factory()->admin()->create();
        $victim = User::factory()->create();
        $this->actingAs($admin);

        $this->post(route('add_user'), [
            'name' => 'Created', 'email' => 'created@example.com', 'user_type' => 'instructor', 'company_name' => 'stl', 'password' => 'long-pass-1',
        ])->assertRedirect(route('users'));
        $created = User::where('email', 'created@example.com')->firstOrFail();
        $this->assertSame('instructor', $created->user_type);
        $this->assertTrue($created->mustChangePassword());

        $this->post(route('user_block_unblock'), ['user_id' => $victim->id])->assertRedirect();
        $this->assertSame(User::STATUS_BLOCKED, $victim->fresh()->active_status);
        $this->post(route('user_block_unblock'), ['user_id' => $victim->id]);
        $this->assertSame(User::STATUS_ACTIVE, $victim->fresh()->active_status);

        // Admins cannot lock themselves out.
        $this->post(route('user_block_unblock'), ['user_id' => $admin->id])->assertForbidden();
        $this->get(route('users', ['bulk_action_btn' => 'delete', 'bulk_ids' => [$admin->id]]));
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_guests_cannot_see_catalogue_pages_but_see_cms_pages(): void
    {
        $this->get('/privacy')->assertOk();
        $this->get('/blog')->assertOk();
        $this->get('/courses/'.$this->course->slug)->assertRedirect(route('login'));
    }
}
