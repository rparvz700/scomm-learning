<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enroll;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_survive_a_deleted_author_and_deleted_reviewer(): void
    {
        $course = Course::factory()->create();
        $reviewer = User::factory()->create();
        Enroll::create(['course_id' => $course->id, 'user_id' => $reviewer->id, 'status' => 'success', 'enrolled_at' => now()]);
        Review::create(['user_id' => $reviewer->id, 'course_id' => $course->id, 'rating' => 5, 'review' => 'ok', 'status' => 1]);

        // The production schema has no foreign keys: simulate rows left behind by deleted users.
        DB::statement('PRAGMA defer_foreign_keys = ON'); // sqlite enforces FKs; the production MySQL schema has none
        User::whereIn('id', [$course->user_id, $reviewer->id])->delete();

        $viewer = User::factory()->create();
        $this->actingAs($viewer)->get(route('courses'))->assertOk()->assertSee('Deleted user');
        $this->actingAs($viewer)->get(route('course', $course->slug))->assertOk();
        $this->actingAs($viewer)->get(route('home'))->assertOk();
    }

    public function test_admin_cannot_delete_users_that_still_author_courses_but_can_delete_others(): void
    {
        $admin = User::factory()->admin()->create();
        $author = Course::factory()->create()->author;
        $student = User::factory()->create();
        $course = Course::factory()->create();
        Enroll::create(['course_id' => $course->id, 'user_id' => $student->id, 'status' => 'success', 'enrolled_at' => now()]);

        $this->actingAs($admin)->post(route('users'), ['bulk_action_btn' => 'delete', 'bulk_ids' => [$author->id, $student->id]])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $author->id]);
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseMissing('enrolls', ['user_id' => $student->id]);
    }

    public function test_orphan_cleanup_command_reports_and_deletes(): void
    {
        $course = Course::factory()->create();
        DB::statement('PRAGMA defer_foreign_keys = ON'); // sqlite enforces FKs; the production MySQL schema has none
        DB::table('enrolls')->insert(['course_id' => $course->id, 'user_id' => 99999, 'status' => 'success']);
        DB::table('reviews')->insert(['course_id' => 88888, 'user_id' => $course->user_id, 'rating' => 3]);

        $this->artisan('lms:clean-orphans')->expectsOutputToContain('2 orphan row(s) found')->assertSuccessful();
        $this->assertDatabaseCount('enrolls', 1);

        $this->artisan('lms:clean-orphans --delete')->expectsOutputToContain('deleted')->assertSuccessful();
        $this->assertDatabaseCount('enrolls', 0);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_password_change_ends_other_sessions(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);
        $oldHash = $user->password;

        $this->actingAs($user)->post(route('profile_reset_password_post'), [
            'old_password' => 'old-password-1',
            'new_password' => 'new-password-1',
            'new_password_confirmation' => 'new-password-1',
        ])->assertRedirect(route('home'));

        $this->assertNotSame($oldHash, $user->fresh()->password);

        // Another device still carries the old password hash in its session: it is signed out.
        auth()->logout();
        $this->actingAs($user->fresh())->withSession(['password_hash_web' => $oldHash])
            ->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_completing_content_needs_post(): void
    {
        $this->actingAs(User::factory()->create())->get('/content_complete/1')->assertStatus(405);
    }
}
