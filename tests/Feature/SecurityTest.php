<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\Media;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Regression tests for the vulnerabilities found in the original code base. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function courseWithLecture(array $courseState = [], bool $preview = false): array
    {
        $course = Course::factory()->create($courseState);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Intro', 'sort_order' => 1]);
        $lecture = Content::create([
            'user_id' => $course->user_id, 'course_id' => $course->id, 'section_id' => $section->id,
            'title' => 'Lecture one', 'slug' => 'lecture-one-'.uniqid(), 'item_type' => 'lecture',
            'status' => 1, 'sort_order' => 1, 'is_preview' => $preview,
        ]);

        return [$course, $section, $lecture];
    }

    public function test_profile_update_cannot_escalate_privileges(): void
    {
        $user = User::factory()->create(['company_name' => 'scomm', 'email' => 'me@example.com']);

        $this->actingAs($user)->post(route('profile_settings'), [
            'name' => 'Renamed',
            'user_type' => 'admin',
            'active_status' => 1,
            'email' => 'attacker@example.com',
            'company_name' => 'stl',
            'password' => 'hacked',
            'emp_id' => 'X',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame(User::ROLE_STUDENT, $user->user_type);
        $this->assertSame('me@example.com', $user->email);
        $this->assertSame('scomm', $user->company_name);
        $this->assertFalse(\Hash::check('hacked', $user->password));
    }

    public function test_students_cannot_reach_instructor_or_admin_areas(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('create_course'))->assertRedirect(route('home'));
        $this->actingAs($student)->get(route('admin'))->assertRedirect(route('home'));
        $this->actingAs($student)->get(route('users'))->assertRedirect(route('home'));
        $this->actingAs($student)->post(route('save_settings'), ['site_title' => 'x'])->assertRedirect(route('home'));
    }

    public function test_instructors_cannot_manage_other_instructors_courses(): void
    {
        [$course, $section, $lecture] = $this->courseWithLecture();
        $intruder = User::factory()->instructor()->create();

        $this->actingAs($intruder);
        $this->get(route('edit_course_information', $course->id))->assertForbidden();
        $this->get(route('edit_course_curriculum', $course->id))->assertForbidden();
        $this->post(route('new_lecture', $course->id), ['title' => 'x', 'section_id' => $section->id])->assertForbidden();
        $this->post(route('update_section', $section->id), ['section_name' => 'hacked'])->assertForbidden();
        $this->post(route('delete_section'), ['section_id' => $section->id])->assertForbidden();
        $this->post(route('delete_item'), ['item_id' => $lecture->id])->assertForbidden();
        $this->post(route('edit_item_form'), ['item_id' => $lecture->id])->assertForbidden();
        $this->post(route('publish_course', $course->id), ['publish_btn' => 'unpublish'])->assertForbidden();

        $this->assertDatabaseHas('contents', ['id' => $lecture->id]);
        $this->assertSame(1, $course->fresh()->status);
    }

    public function test_the_course_owner_and_admins_can_manage_a_course(): void
    {
        [$course] = $this->courseWithLecture();

        $this->actingAs($course->author)->get(route('edit_course_information', $course->id))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('edit_course_information', $course->id))->assertOk();
    }

    public function test_unenrolled_students_cannot_open_lectures_but_enrolled_ones_can(): void
    {
        [$course, , $lecture] = $this->courseWithLecture();
        $student = User::factory()->create();
        $url = route('single_lecture', [$course->slug, $lecture->id]);

        $page = $this->actingAs($student)->get($url)->assertOk();
        $this->assertStringNotContainsString('lecture-video-wrapper', $page->getContent());

        Enroll::create(['course_id' => $course->id, 'user_id' => $student->id, 'status' => 'success', 'enrolled_at' => now()]);
        $this->actingAs($student)->get($url)->assertOk();
    }

    public function test_lecture_url_must_match_its_course(): void
    {
        [$course, , $lecture] = $this->courseWithLecture();
        $other = Course::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('single_lecture', [$other->slug, $lecture->id]))
            ->assertNotFound();
    }

    public function test_draft_courses_are_hidden_from_students(): void
    {
        $draft = Course::factory()->draft()->create();

        $this->actingAs(User::factory()->create())->get(route('course', $draft->slug))->assertForbidden();
        $this->actingAs($draft->author)->get(route('course', $draft->slug))->assertOk();
    }

    public function test_certificates_need_completed_progress(): void
    {
        [$course] = $this->courseWithLecture();
        $student = User::factory()->create();
        Enroll::create(['course_id' => $course->id, 'user_id' => $student->id, 'status' => 'success', 'enrolled_at' => now()]);

        // Name/date in the query string are ignored; without 100% progress there is no certificate.
        $this->actingAs($student)->get(route('certificate_download', $course->id).'?name=Someone+Else&date_compl=2020')
            ->assertForbidden();

        // Not enrolled at all.
        $this->actingAs(User::factory()->create())->get(route('certificate_download', $course->id))->assertForbidden();
    }

    public function test_certificate_pdf_is_generated_from_stored_progress(): void
    {
        [$course] = $this->courseWithLecture();
        $student = User::factory()->create();
        Enroll::create(['course_id' => $course->id, 'user_id' => $student->id, 'status' => 'success', 'enrolled_at' => now()]);
        foreach ($course->contents as $item) {
            complete_content($item, $student);
        }

        $response = $this->actingAs($student)->get(route('certificate_download', $course->id));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_clear_cache_route_no_longer_exists(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/clear')->assertNotFound();
    }

    public function test_hr_api_requires_the_bearer_token(): void
    {
        $payload = [
            'name' => 'New Hire', 'hr_id' => 'E-100', 'gender' => 'female', 'company_name' => 'scomm',
            'designation' => 'Analyst', 'phone' => '0123', 'email' => 'new.hire@example.com',
        ];

        $this->postJson('/api/new-user', $payload)->assertUnauthorized();
        $this->postJson('/api/new-user', $payload, ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->assertDatabaseMissing('users', ['email' => 'new.hire@example.com']);

        $this->postJson('/api/v1/employees', $payload, ['Authorization' => 'Bearer test-token'])
            ->assertCreated()
            ->assertJsonMissingPath('user.password');

        $hire = User::where('email', 'new.hire@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_STUDENT, $hire->user_type);
        $this->assertTrue($hire->mustChangePassword());
        // No fixed default password any more.
        $this->assertFalse(\Hash::check('abc123', $hire->password));
    }

    public function test_hr_api_is_disabled_when_no_token_is_configured(): void
    {
        config(['lms.api_token' => '']);

        $this->postJson('/api/v1/employees', [], ['Authorization' => 'Bearer '])->assertUnauthorized();
    }

    public function test_hr_api_enrolls_new_employees_in_their_company_course(): void
    {
        $course = Course::factory()->create();
        config(['lms.companies.scomm.default_course_id' => $course->id]);

        $this->postJson('/api/v1/employees', [
            'name' => 'New Hire', 'hr_id' => 'E-101', 'gender' => 'male', 'company_name' => 'scomm',
            'designation' => 'Analyst', 'phone' => '0123', 'email' => 'hire2@example.com',
        ], ['Authorization' => 'Bearer test-token'])->assertCreated();

        $hire = User::where('email', 'hire2@example.com')->firstOrFail();
        $this->assertNotNull($hire->isEnrolled($course->id));
    }

    public function test_user_input_is_sanitised_before_it_is_stored(): void
    {
        $instructor = User::factory()->instructor()->create();
        $category = Category::create(['category_name' => 'Cat', 'slug' => 'cat', 'category_id' => 0, 'step' => 0]);
        $topic = Category::create(['category_name' => 'Topic', 'slug' => 'topic', 'category_id' => $category->id, 'step' => 1]);

        $this->actingAs($instructor)->post(route('create_course'), [
            'title' => 'Safe <script>alert(1)</script>title',
            'category_id' => $category->id,
            'topic_id' => $topic->id,
        ])->assertRedirect();

        $course = Course::firstOrFail();
        $this->assertStringNotContainsString('<script', $course->title);

        $this->actingAs($instructor)->post(route('edit_course_information', $course->id), [
            'title' => 'Safe title',
            'category_id' => $category->id,
            'topic_id' => $topic->id,
            'description' => '<p onclick="steal()">Hello</p><script>alert(1)</script><img src=x onerror=alert(1)>',
        ])->assertRedirect();

        $description = $course->fresh()->description;
        $this->assertStringContainsString('Hello', $description);
        $this->assertStringNotContainsString('<script', $description);
        $this->assertStringNotContainsString('onclick', $description);
        $this->assertStringNotContainsString('onerror', $description);
    }

    public function test_media_upload_rejects_executable_files_and_only_deletes_own_files(): void
    {
        \Storage::fake('media');
        config(['filesystems.disks.media.root' => storage_path('framework/testing/media-'.uniqid())]);

        $owner = User::factory()->instructor()->create();
        $other = User::factory()->instructor()->create();

        $bad = UploadedFile::fake()->create('shell.php', 1, 'application/x-php');
        $this->actingAs($owner)->postJson(route('post_media_upload'), ['files' => [$bad]])
            ->assertOk()->assertJson(['success' => false]);
        $this->assertDatabaseCount('media', 0);

        // Deleting somebody else's file does nothing.
        $media = Media::create(['user_id' => $owner->id, 'name' => 'a.pdf', 'slug' => 'a', 'slug_ext' => 'a.pdf', 'mime_type' => 'application/pdf']);
        $this->actingAs($other)->postJson(route('delete_media'), ['media_ids' => (string) $media->id])->assertOk();
        $this->assertDatabaseHas('media', ['id' => $media->id]);

        $this->actingAs($owner)->postJson(route('delete_media'), ['media_ids' => (string) $media->id])->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_settings_endpoint_ignores_unknown_option_keys(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('save_settings'), [
            'site_title' => 'My Portal',
            'current_theme' => '../../evil',
            'stripe_live_secret_key' => 'x',
        ])->assertRedirect();

        $this->assertSame('My Portal', get_option('site_title'));
        $this->assertNull(get_option('current_theme'));
        $this->assertNull(get_option('stripe_live_secret_key'));
    }
}
