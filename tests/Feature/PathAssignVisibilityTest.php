<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PathAssignVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_path_is_offered_on_the_assign_learning_screen(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Course::factory()->create(['status' => 1, 'title' => 'Course A']);

        $this->post(route('learning.paths.store'), ['title' => 'Onboarding path', 'company' => 'all'])->assertRedirect();
        $this->get(route('learning.assignments'))->assertOk()->assertDontSee('Onboarding path');   // a draft is not assignable yet

        $path = LearningPath::firstOrFail();
        $this->post(route('learning.paths.update', $path->id), ['title' => 'Onboarding path', 'company' => 'all', 'status' => 'published'])->assertSessionHasNoErrors();

        $this->get(route('learning.assignments'))->assertOk()->assertSee('Onboarding path');
    }

    public function test_a_published_path_without_a_learning_item_is_repaired_and_grouped_in_the_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $course = Course::factory()->create(['status' => 1, 'title' => 'Course A']);
        $path = LearningPath::create(['title' => 'Lost item path', 'company' => 'all', 'status' => 'published']);
        LearningItem::where('type', 'path')->delete();   // simulate a path whose registry row is missing

        $this->get(route('learning.assignments'))->assertOk()->assertSee('Lost item path')->assertSee(__('ui.learning.type_path'))->assertSee('Course A');
        $this->assertSame('published', $path->item()->status);
    }
}
