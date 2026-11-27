<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\Section;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Query budget for the busiest screens: a fixed ceiling, and no growth when the catalogue grows (no N+1).
 */
class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    private function seedCourses(User $user, int $n): Course
    {
        $last = null;
        foreach (range(1, $n) as $i) {
            $course = Course::factory()->create(['status' => 1, 'company' => 'all']);
            $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
            Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'L', 'slug' => "l-{$course->id}", 'sort_order' => 1, 'status' => 1]);
            $course->sync_everything();
            if ($i % 2 === 0) {
                app(AssignmentService::class)->assign(LearningItem::forCourse($course), 'user', (string) $user->id, now()->addDays($i));
            }
            $last = $course;
        }

        return $last;
    }

    private function queries(User $user, string $url): int
    {
        $this->actingAs($user)->get($url)->assertOk();   // warm caches (options, locale)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_busy_pages_stay_within_budget_and_do_not_grow_with_the_catalogue(): void
    {
        $user = User::factory()->create();
        $last = $this->seedCourses($user, 6);
        $user->enrollIn($last);
        $lecture = $last->contents()->first();

        $pages = [
            'home' => route('home'),
            'catalogue' => route('courses'),
            'my learning' => route('enrolled_courses'),
            'course' => route('course', $last->slug),
            'lecture' => route('single_lecture', [$last->slug, $lecture->id]),
        ];
        $small = array_map(fn ($url) => $this->queries($user, $url), $pages);

        $this->seedCourses($user, 24);
        $large = array_map(fn ($url) => $this->queries($user, $url), $pages);

        foreach ($pages as $name => $url) {
            $this->assertLessThanOrEqual(in_array($name, ['course', 'lecture'], true) ? 30 : ($name === 'my learning' ? 36 : 22), $large[$name], "$name uses {$large[$name]} queries"); // the course page carries reviews, announcements and learning tools
            $this->assertLessThanOrEqual($small[$name] + 4, $large[$name], "$name grows with the catalogue: {$small[$name]} -> {$large[$name]}");
        }
    }
}
