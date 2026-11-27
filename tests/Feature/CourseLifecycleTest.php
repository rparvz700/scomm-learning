<?php

namespace Tests\Feature;

use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Section;
use App\Models\User;
use App\Services\CourseLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_publish_and_unpublish(): void
    {
        $owner = User::factory()->instructor()->create();
        $later = Course::factory()->create(['user_id' => $owner->id, 'status' => 0, 'publish_at' => now()->subMinute()]);
        $future = Course::factory()->create(['status' => 0, 'publish_at' => now()->addDay()]);
        $ending = Course::factory()->create(['status' => 1, 'unpublish_at' => now()->subMinute()]);

        $result = app(CourseLifecycle::class)->publishScheduled();

        $this->assertSame(['published' => 1, 'unpublished' => 1], $result);
        $this->assertSame(1, $later->fresh()->status);
        $this->assertNull($later->fresh()->publish_at);
        $this->assertSame(0, $future->fresh()->status);
        $this->assertSame(4, $ending->fresh()->status);
        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_review_reminders_only_for_stale_or_due_published_courses(): void
    {
        $owner = User::factory()->instructor()->create();
        $due = Course::factory()->create(['user_id' => $owner->id, 'status' => 1, 'review_due_at' => now()->subDay()]);
        $fresh = Course::factory()->create(['status' => 1]);
        $draft = Course::factory()->create(['status' => 0, 'review_due_at' => now()->subDay()]);

        $this->assertSame(1, app(CourseLifecycle::class)->remindReviews());
        $this->assertTrue($due->fresh()->review_due_at->isFuture());   // re-armed
        $this->assertSame(0, app(CourseLifecycle::class)->remindReviews());
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->assertNull($fresh->fresh()->review_due_at);
        $this->assertNotNull($draft);
    }

    public function test_recertification_restarts_old_completions_only(): void
    {
        $course = Course::factory()->create(['status' => 1]);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $lesson = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'L', 'slug' => 'l-r', 'sort_order' => 1, 'status' => 1]);
        $course->sync_everything();
        LearningItem::forCourse($course)->update(['recertify_months' => 12]);

        $old = User::factory()->create();
        $recent = User::factory()->create();
        foreach ([$old, $recent] as $user) {
            $user->enrollIn($course);
            complete_content($lesson, $user);
            $user->complete_course($course->id);
        }
        LearningRecord::where('user_id', $old->id)->update(['completed_at' => now()->subMonths(13)]);

        $this->assertSame(1, app(CourseLifecycle::class)->recertify(true));
        $this->assertSame('completed', LearningRecord::where('user_id', $old->id)->value('status'));

        $this->artisan('lms:lifecycle')->assertSuccessful();

        $record = LearningRecord::where('user_id', $old->id)->first();
        $this->assertSame('not_started', $record->status);
        $this->assertNotNull($record->assignment_id);
        $this->assertSame(0, Complete::where('user_id', $old->id)->count());
        $this->assertSame('completed', LearningRecord::where('user_id', $recent->id)->value('status'));
        $this->assertTrue($old->unreadNotifications->contains(fn ($n) => $n->data['kind'] === 'recertify'));
    }

    public function test_scheduling_form_is_for_people_who_may_publish(): void
    {
        $owner = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);

        $this->actingAs($owner)->post(route('studio.schedule', $course->id), ['publish_at' => now()->addDay()->toDateTimeString()])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('studio.schedule', $course->id), ['publish_at' => now()->addDay()->toDateTimeString(), 'recertify_months' => 12])->assertSessionHasNoErrors();
        $this->assertNotNull($course->fresh()->publish_at);
        $this->assertSame(12, (int) LearningItem::forCourse($course)->recertify_months);
        $this->post(route('studio.schedule', $course->id), ['publish_at' => '2001-01-01 10:00'])->assertSessionHasErrors('publish_at');
    }
}
