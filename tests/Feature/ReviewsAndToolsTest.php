<?php

namespace Tests\Feature;

use App\Console\Commands\SendLearningReminders;
use App\Models\Content;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\LearningReminder;
use App\Models\LectureBookmark;
use App\Models\LectureNote;
use App\Models\Review;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewsAndToolsTest extends TestCase
{
    use RefreshDatabase;

    private function setUpCourse(): array
    {
        $teacher = User::factory()->instructor()->create(['name' => 'Tina Teacher']);
        $course = Course::factory()->create(['user_id' => $teacher->id, 'status' => 1, 'title' => 'Speaking up']);
        $course->instructors()->syncWithoutDetaching([$teacher->id => ['added_at' => now()]]);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        $lesson = Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'Opening', 'slug' => 'op-'.$course->id, 'sort_order' => 1, 'status' => 1]);
        $course->sync_everything();

        return [$teacher, $course->fresh(), $lesson];
    }

    public function test_reviews_are_written_summarised_answered_and_deleted(): void
    {
        [$teacher, $course] = $this->setUpCourse();
        $a = User::factory()->create(['name' => 'Amina']);
        $b = User::factory()->create(['name' => 'Bashir']);
        $stranger = User::factory()->create();
        $a->enrollIn($course);
        $b->enrollIn($course);

        $this->actingAs($a)->post(route('save_review', $course->id), ['rating_value' => 5, 'review' => 'Excellent course'])->assertRedirect();
        $this->actingAs($b)->post(route('save_review', $course->id), ['rating_value' => 3, 'review' => 'Okay'])->assertRedirect();
        $this->actingAs($stranger)->post(route('save_review', $course->id), ['rating_value' => 1])->assertForbidden();

        $this->assertSame(2, (int) $course->fresh()->rating_count);
        $this->assertEquals(4.0, (float) $course->fresh()->rating_value);

        $this->actingAs($a)->get(route('course', $course->slug))->assertOk()->assertSee('Excellent course')->assertSee('Okay');
        $this->get(route('course', ['slug' => $course->slug, 'stars' => 5]))->assertOk()->assertSee('Excellent course')->assertDontSee('Okay');

        // the course team answers; a reply never counts as a rating
        $review = Review::where('user_id', $a->id)->firstOrFail();
        $this->actingAs($b)->post(route('review_reply', $review->id), ['reply' => 'Thanks'])->assertForbidden();
        $this->actingAs($teacher)->post(route('review_reply', $review->id), ['reply' => 'Thank you, Amina!'])->assertRedirect();
        $this->get(route('course', $course->slug))->assertSee('Thank you, Amina!');
        $b->enrollIn($course);
        $this->actingAs($b)->post(route('save_review', $course->id), ['rating_value' => 4])->assertRedirect();
        $this->assertSame(2, (int) $course->fresh()->rating_count);
        $this->assertEquals(4.5, (float) $course->fresh()->rating_value);

        // only the author (or the team) deletes
        $this->actingAs($b)->delete(route('review_delete', $review->id))->assertForbidden();
        $this->actingAs($a)->delete(route('review_delete', $review->id))->assertRedirect();
        $this->assertSame(1, (int) $course->fresh()->rating_count);
        $this->assertSame(0, Review::where('review_id', $review->id)->count());
    }

    public function test_announcements_notify_enrolled_learners_and_only_the_team_can_post(): void
    {
        [$teacher, $course] = $this->setUpCourse();
        $learner = User::factory()->create();
        $learner->enrollIn($course);
        $learner->notifications()->delete();

        $this->actingAs($learner)->post(route('announce', $course->id), ['title' => 'Hi', 'body' => 'x'])->assertForbidden();
        $this->actingAs($teacher)->post(route('announce', $course->id), ['title' => 'New week', 'body' => '<p>Week 2 is live</p><script>x()</script>'])->assertRedirect();

        $this->assertStringNotContainsString('script', CourseAnnouncement::first()->body);
        $this->assertTrue($learner->unreadNotifications->contains(fn ($n) => $n->data['kind'] === 'announcement'));
        $this->actingAs($learner)->get(route('course', $course->slug))->assertOk()->assertSee('New week')->assertSee('Week 2 is live');
    }

    public function test_study_reminders_are_saved_and_sent_once_a_day_until_the_course_is_done(): void
    {
        [, $course] = $this->setUpCourse();
        $learner = User::factory()->create();
        $stranger = User::factory()->create();
        $learner->enrollIn($course);
        $learner->notifications()->delete();

        $this->actingAs($stranger)->post(route('reminder_save', $course->id), ['days' => [1], 'at' => '09:00'])->assertForbidden();
        $this->actingAs($learner)->post(route('reminder_save', $course->id), ['days' => [], 'at' => '09:00'])->assertSessionHasErrors('days');
        $this->post(route('reminder_save', $course->id), ['days' => [now()->dayOfWeekIso], 'at' => '00:00'])->assertSessionHasNoErrors();
        $this->assertSame(1, LearningReminder::count());

        $this->artisan('lms:learning-reminders')->assertSuccessful();
        $this->artisan('lms:learning-reminders')->assertSuccessful();   // same day: nothing more
        $this->assertSame(1, $learner->notifications()->get()->filter(fn ($n) => $n->data['kind'] === 'study_reminder')->count());

        LearningReminder::query()->update(['last_sent_on' => now()->subDay()]);
        $learner->complete_course($course->id);
        $learner->notifications()->delete();
        $this->artisan('lms:learning-reminders')->assertSuccessful();
        $this->assertSame(0, $learner->notifications()->count());   // finished: no nudge

        $this->delete(route('reminder_delete', $course->id))->assertRedirect();
        $this->assertSame(0, LearningReminder::count());
        $this->assertTrue(class_exists(SendLearningReminders::class));
    }

    public function test_bookmarks_and_note_deep_links(): void
    {
        [, $course, $lesson] = $this->setUpCourse();
        $learner = User::factory()->create();
        $stranger = User::factory()->create();
        $learner->enrollIn($course);
        LectureNote::create(['user_id' => $learner->id, 'content_id' => $lesson->id, 'position' => 75, 'body' => 'Key idea here']);

        $this->actingAs($stranger)->postJson(route('player_bookmark', $lesson->id))->assertForbidden();
        $this->actingAs($learner)->postJson(route('player_bookmark', $lesson->id))->assertOk()->assertJson(['bookmarked' => true]);
        $this->assertSame(1, LectureBookmark::count());

        $this->get(route('course', $course->slug))->assertOk()->assertSee('Opening')->assertSee('Key idea here')->assertSee('?t=75', false);
        $this->get(route('single_lecture', [$course->slug, $lesson->id]).'?t=75')->assertOk();

        $this->postJson(route('player_bookmark', $lesson->id))->assertJson(['bookmarked' => false]);
        $this->assertSame(0, LectureBookmark::count());
    }
}
