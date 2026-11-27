<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Attempt;
use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\Media;
use App\Models\Post;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Covers the second hardening pass: private media, progress, retakes, uniqueness, admin CRUD. */
class SecondPassTest extends TestCase
{
    use RefreshDatabase;

    private function course(): array
    {
        $course = Course::factory()->create();
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $lecture = Content::create(['user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
            'title' => 'L', 'slug' => 'l-'.uniqid(), 'item_type' => 'lecture', 'status' => 1, 'sort_order' => 1]);

        return [$course, $section, $lecture];
    }

    private function enroll(User $user, Course $course): void
    {
        Enroll::create(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'success', 'enrolled_at' => now()]);
    }

    public function test_private_files_are_streamed_only_through_signed_urls_of_the_same_user(): void
    {
        $root = storage_path('framework/testing/private-'.uniqid());
        config(['filesystems.disks.media_private.root' => $root]);
        Storage::disk('media_private')->put('doc.pdf', '%PDF-1.4 test');

        $media = Media::create(['user_id' => 1, 'name' => 'doc.pdf', 'slug' => 'doc', 'slug_ext' => 'doc.pdf', 'mime_type' => 'application/pdf']);
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $url = $this->actingAs($owner)->app->make('url')->temporarySignedRoute('media_stream', now()->addHour(), ['media' => $media->id, 'user' => $owner->id]);

        $this->actingAs($owner)->get($url)->assertOk();                 // the user it was signed for
        $this->actingAs($other)->get($url)->assertForbidden();          // a copied link is useless to somebody else
        $this->actingAs($owner)->get(route('media_stream', $media->id))->assertForbidden(); // unsigned
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));              // not signed in
    }

    public function test_new_uploads_of_documents_are_stored_privately_images_publicly(): void
    {
        config([
            'filesystems.disks.media_private.root' => storage_path('framework/testing/private-'.uniqid()),
            'filesystems.disks.media.root' => storage_path('framework/testing/public-'.uniqid()),
        ]);
        $user = User::factory()->instructor()->create();

        $this->actingAs($user)->postJson(route('post_media_upload'), ['files' => [
            UploadedFile::fake()->create('handbook.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('cover.png', 400, 300),
        ]])->assertJson(['success' => true]);

        $pdf = Media::where('slug_ext', 'like', 'handbook%')->firstOrFail();
        $image = Media::where('slug_ext', 'like', 'cover%')->firstOrFail();

        $this->assertTrue(Storage::disk('media_private')->exists($pdf->slug_ext));
        $this->assertFalse(current_disk()->exists($pdf->slug_ext));
        $this->assertTrue(current_disk()->exists('images/'.$image->slug_ext));
        $this->assertStringContainsString('signature=', media_file_uri($pdf));
        $this->assertStringNotContainsString('signature=', media_file_uri($image));
    }

    public function test_pdf_preview_follows_the_attachment_permissions(): void
    {
        config(['filesystems.disks.media_private.root' => storage_path('framework/testing/private-'.uniqid())]);
        Storage::disk('media_private')->put('slides.pdf', '%PDF-1.4 test');
        [$course, , $lecture] = $this->course();
        $media = Media::create(['user_id' => $course->user_id, 'name' => 'slides.pdf', 'slug' => 'slides', 'slug_ext' => 'slides.pdf', 'mime_type' => 'application/pdf']);
        $attachment = Attachment::create(['belongs_course_id' => $course->id, 'content_id' => $lecture->id, 'media_id' => $media->id, 'hash_id' => 'h'.uniqid()]);
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('attachment_view', $attachment->hash_id))->assertForbidden();

        $this->enroll($student, $course);
        $this->actingAs($student)->get(route('attachment_view', $attachment->hash_id))->assertOk();
    }

    public function test_progress_is_computed_from_completion_rows_not_a_stale_cache(): void
    {
        [$course, $section, $lecture] = $this->course();
        $student = User::factory()->create();
        $this->enroll($student, $course);

        complete_content($lecture, $student);
        $this->assertSame(100, $course->completed_percent($student));

        // The instructor adds a lesson: progress drops without anybody recalculating anything.
        Content::create(['user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
            'title' => 'L2', 'slug' => 'l2', 'item_type' => 'lecture', 'status' => 1, 'sort_order' => 2]);
        $this->assertSame(50, $course->fresh()->completed_percent($student));

        // Stale rows of deleted lessons never push it over 100.
        DB::table('completes')->insert(['user_id' => $student->id, 'course_id' => $course->id, 'content_id' => 9999, 'completed_at' => now()]);
        $this->assertSame(50, $course->fresh()->completed_percent($student));
    }

    public function test_enrolments_are_unique_and_a_duplicate_is_reported_as_already_enrolled(): void
    {
        [$course] = $this->course();
        $student = User::factory()->create();
        $this->enroll($student, $course);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->enroll($student, $course);
    }

    public function test_quiz_can_be_retaken_only_while_attempts_remain(): void
    {
        [$course, $section] = $this->course();
        $quiz = Content::create(['user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
            'title' => 'Quiz', 'slug' => 'q-'.uniqid(), 'item_type' => 'quiz', 'status' => 1, 'sort_order' => 5,
            'options' => json_encode(['time_limit' => 10, 'questions_limit' => 1, 'passing_score' => 50, 'max_attempts' => 2])]);
        $question = Question::create(['quiz_id' => $quiz->id, 'title' => 'Q', 'type' => 'radio', 'score' => 1, 'sort_order' => 1]);
        QuestionOption::create(['question_id' => $question->id, 'title' => 'a', 'is_correct' => 1, 'sort_order' => 1]);

        $student = User::factory()->create();
        $this->enroll($student, $course);
        $this->actingAs($student);

        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertOk();
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id]); // still running: no second attempt
        $this->assertSame(1, Attempt::count());

        Attempt::first()->update(['status' => 'finished']);
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertOk();
        $this->assertSame(2, Attempt::count());

        Attempt::latest('id')->first()->update(['status' => 'finished']);
        $this->postJson(route('start_quiz'), ['quiz_id' => $quiz->id])->assertOk();
        $this->assertSame(2, Attempt::count()); // limit reached
        $this->get(route('single_quiz', [$course->slug, $quiz->id]))->assertOk();
    }

    public function test_admin_category_and_page_crud(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('category_create'), ['category_name' => 'Safety', 'status' => 1])->assertRedirect();
        $category = Category::where('category_name', 'Safety')->firstOrFail();
        $this->assertSame(0, (int) $category->step);

        $this->post(route('category_edit', $category->id), ['category_name' => 'Safety & Health', 'status' => 1])->assertRedirect();
        $this->assertSame('Safety & Health', $category->fresh()->category_name);

        // navigation cache is flushed on change
        $this->assertTrue(Category::navigation()->contains('id', $category->id));
        $this->postJson(route('delete_category'), ['categories' => [$category->id]])->assertJson(['success' => true]);
        $this->assertFalse(Category::navigation()->contains('id', $category->id));

        $this->post(route('create_page'), ['title' => 'Handbook', 'post_content' => '<p>Hi</p><script>x()</script>'])->assertRedirect(route('pages'));
        $page = Post::where('slug', 'handbook')->firstOrFail();
        $this->assertStringNotContainsString('<script', $page->post_content);
        $this->get('/handbook')->assertOk()->assertSee('Hi');
    }

    public function test_instructor_quiz_authoring_creates_questions_and_options(): void
    {
        [$course, $section] = $this->course();
        $this->actingAs($course->author);

        $quizId = $this->postJson(route('new_quiz', $course->id), ['title' => 'Safety quiz', 'section_id' => $section->id])->json('item_id');
        $this->assertNotNull($quizId);

        $this->postJson(route('create_question', [$course->id, $quizId]), [
            'question_title' => 'Which is right?', 'question_type' => 'radio', 'score' => 2,
            'options' => ['{index}' => ['title' => 'tmpl'], 1 => ['title' => 'A', 'is_correct' => 1], 2 => ['title' => 'B']],
        ])->assertJson(['success' => true]);

        $question = Question::firstOrFail();
        $this->assertSame(2, QuestionOption::where('question_id', $question->id)->count());

        $this->postJson(route('update_quiz', [$course->id, $quizId]), ['title' => 'Safety quiz', 'quiz_option' => ['time_limit' => 5, 'max_attempts' => 3]])->assertJson(['success' => true]);
        $this->assertSame(3, (int) Content::find($quizId)->option('max_attempts'));

        // Another instructor cannot touch the question.
        $this->actingAs(User::factory()->instructor()->create())
            ->postJson(route('delete_question'), ['question_id' => $question->id])->assertForbidden();
        $this->assertDatabaseHas('questions', ['id' => $question->id]);
    }

    public function test_pages_no_longer_load_third_party_scripts_from_cdns(): void
    {
        [$course, , $lecture] = $this->course();
        $this->actingAs($course->author);

        foreach ([route('edit_course_curriculum', $course->id), route('single_lecture', [$course->slug, $lecture->id]), route('home')] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertDoesNotMatchRegularExpression('#<script[^>]+src="https?://(?!localhost|www\.youtube\.com)#', $html, $url);
            $this->assertDoesNotMatchRegularExpression('#<link[^>]+href="https?://(?!localhost)#', $html, $url);
        }
    }
}
