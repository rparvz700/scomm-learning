<?php

namespace Tests\Feature;

use App\Events\LearningActivityCompleted;
use App\Models\Complete;
use App\Models\Content;
use App\Models\Course;
use App\Models\Department;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Section;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LearningCoreTest extends TestCase
{
    use RefreshDatabase;

    private function courseWithLectures(int $n = 2): Course
    {
        $course = Course::factory()->create(['status' => 1, 'company' => 'all']);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Intro', 'sort_order' => 1]);
        foreach (range(1, $n) as $i) {
            Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => "L$i", 'slug' => "l$i-{$course->id}", 'sort_order' => $i, 'status' => 1]);
        }

        return $course;
    }

    public function test_courses_are_mirrored_into_the_registry(): void
    {
        $course = Course::factory()->create(['title' => 'Safety', 'status' => 1]);

        $item = LearningItem::where('type', 'course')->where('source_id', $course->id)->firstOrFail();
        $this->assertSame('Safety', $item->title);
        $this->assertSame('published', $item->status);
        $this->assertNotEmpty($item->uid);

        $course->update(['status' => 4]);
        $this->assertSame('archived', $item->fresh()->status);

        $course->delete();
        $this->assertDatabaseMissing('learning_items', ['id' => $item->id]);
    }

    public function test_enrolling_progress_and_completion_write_the_record(): void
    {
        Event::fake([LearningActivityCompleted::class]);
        $course = $this->courseWithLectures(2);
        $user = User::factory()->create();

        $user->enrollIn($course);
        $record = LearningRecord::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('not_started', $record->status);

        complete_content($course->contents()->first(), $user);
        $this->assertSame('in_progress', $record->fresh()->status);
        $this->assertSame(50, $record->fresh()->progress);

        complete_content($course->contents()->latest('id')->first(), $user);
        $user->complete_course($course->id);
        $user->complete_course($course->id);   // idempotent

        $this->assertSame('completed', $record->fresh()->status);
        $this->assertSame(100, $record->fresh()->progress);
        $this->assertNotNull($record->fresh()->completed_at);
        Event::assertDispatchedTimes(LearningActivityCompleted::class, 1);
    }

    public function test_an_assignment_enrols_and_creates_records_for_the_whole_department(): void
    {
        $course = $this->courseWithLectures();
        $dept = Department::create(['name' => 'Network']);
        $in = User::factory()->count(2)->create(['department_id' => $dept->id]);
        $out = User::factory()->create();

        $assignment = app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'department', (string) $dept->id, now()->addDays(14));

        foreach ($in as $user) {
            $this->assertNotNull($user->isEnrolled($course->id));
            $this->assertDatabaseHas('learning_records', ['user_id' => $user->id, 'assignment_id' => $assignment->id, 'status' => 'not_started']);
        }
        $this->assertNull($out->isEnrolled($course->id));
        $this->assertTrue(LearningItem::forCourse($course)->mandatory);
    }

    public function test_backfill_command_builds_records_from_legacy_rows(): void
    {
        $course = $this->courseWithLectures(1);
        $user = User::factory()->create();
        DB::table('enrolls')->insert(['course_id' => $course->id, 'user_id' => $user->id, 'status' => 'success', 'enrolled_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        Complete::create(['user_id' => $user->id, 'completed_course_id' => $course->id, 'completed_at' => now()]);
        LearningRecord::query()->delete();

        $this->artisan('lms:sync-learning')->assertSuccessful();

        $this->assertSame('completed', LearningRecord::where('user_id', $user->id)->value('status'));
    }
}
