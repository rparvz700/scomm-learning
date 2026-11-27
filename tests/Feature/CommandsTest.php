<?php

namespace Tests\Feature;

use App\Mail\CourseReminder;
use App\Models\Content;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_passwords_of_unused_accounts_are_invalidated(): void
    {
        $unused = User::factory()->mustChangePassword()->create(['password' => 'abc123']);
        $custom = User::factory()->mustChangePassword()->create(['password' => 'something-else']);
        $active = User::factory()->create(['password' => 'abc123']); // already chose it themselves

        $this->artisan('lms:invalidate-default-passwords --dry-run')->expectsOutputToContain('1 account(s) still use');
        $this->assertTrue(Hash::check('abc123', $unused->fresh()->password));

        $this->artisan('lms:invalidate-default-passwords')->expectsOutputToContain('1 account(s) used');

        $this->assertFalse(Hash::check('abc123', $unused->fresh()->password));
        $this->assertTrue(Hash::check('something-else', $custom->fresh()->password));
        $this->assertTrue(Hash::check('abc123', $active->fresh()->password));
    }

    public function test_reminders_go_to_enrolled_users_who_have_not_finished(): void
    {
        Mail::fake();
        $course = Course::factory()->create(['est_completion_date' => now()->addWeek()]);
        $done = User::factory()->create();
        $pending = User::factory()->create();

        foreach ([$done, $pending] as $user) {
            Enroll::create(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'success', 'enrolled_at' => now()]);
        }
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $lecture = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'title' => 'L', 'slug' => 'l', 'item_type' => 'lecture', 'status' => 1, 'sort_order' => 1]);
        complete_content($lecture, $done);

        config(['lms.reminder.throttle_seconds' => 0]);
        $this->artisan('lms:send-reminders --upcoming')->assertSuccessful();

        Mail::assertQueued(CourseReminder::class, fn ($mail) => $mail->hasTo($pending->email));
        Mail::assertNotQueued(CourseReminder::class, fn ($mail) => $mail->hasTo($done->email));
    }

    public function test_the_scheduler_is_registered(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('lms:send-reminders')->assertSuccessful();
    }
}
