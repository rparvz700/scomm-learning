<?php

namespace Tests\Feature;

use App\Livewire\Shell\Notifications;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\User;
use App\Notifications\LearningNotice;
use App\Services\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_notifies_and_the_bell_shows_and_clears_it(): void
    {
        $course = Course::factory()->create(['status' => 1, 'title' => 'Fire safety']);
        $user = User::factory()->create();

        app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'user', (string) $user->id, now()->addDays(7));

        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->actingAs($user);
        Livewire::test(Notifications::class)
            ->assertSee('Fire safety')
            ->call('markAllRead');

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_a_user_cannot_open_somebody_elses_notice(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new LearningNotice('completed', 'Secret', 'http://localhost/x'));
        $id = $owner->notifications()->first()->id;

        $this->actingAs(User::factory()->create());
        Livewire::test(Notifications::class)->call('open', $id)->assertNoRedirect();

        $this->assertNull($owner->notifications()->first()->read_at);
    }

    public function test_reminders_go_to_unfinished_people_on_the_configured_days(): void
    {
        $course = Course::factory()->create(['status' => 1]);
        $late = User::factory()->create();
        $done = User::factory()->create();

        $assignment = app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'company', 'x', now()->addDays(3), [3]);
        // company "x" has nobody; assign individually instead
        foreach ([$late, $done] as $u) {
            app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'user', (string) $u->id, now()->addDays(3), [3]);
        }
        $done->complete_course($course->id);
        $late->notifications()->delete();
        $done->notifications()->delete();

        $this->artisan('lms:remind-assignments')->assertSuccessful();

        $this->assertSame(1, $late->notifications()->count());
        $this->assertSame('reminder', $late->notifications()->first()->data['kind']);
        $this->assertSame(0, $done->notifications()->count());
    }
}
