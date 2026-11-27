<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Content;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\Section;
use App\Models\User;
use App\Services\AssignmentService;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningPathTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $title): Course
    {
        $course = Course::factory()->create(['status' => 1, 'title' => $title, 'company' => 'all']);
        $section = Section::create(['course_id' => $course->id, 'section_name' => 'S', 'sort_order' => 1]);
        Content::create(['course_id' => $course->id, 'section_id' => $section->id, 'item_type' => 'lecture', 'title' => 'L', 'slug' => 'l-'.$course->id, 'sort_order' => 1, 'status' => 1]);
        $course->sync_everything();

        return $course->fresh();
    }

    private function path(array $courses, string $status = 'published'): LearningPath
    {
        $path = LearningPath::create(['title' => 'New joiner path', 'description' => 'Start here', 'company' => 'all', 'status' => $status]);
        foreach ($courses as $i => $course) {
            LearningPathCourse::create(['learning_path_id' => $path->id, 'learning_item_id' => LearningItem::forCourse($course)->id, 'position' => $i + 1]);
        }

        return $path;
    }

    public function test_a_path_is_a_learning_item_and_follows_its_status(): void
    {
        $path = $this->path([]);
        $item = $path->item();
        $this->assertSame('path', $item->type);
        $this->assertSame('published', $item->status);

        $path->update(['status' => 'archived']);
        $this->assertSame('archived', $item->fresh()->status);
        $path->delete();
        $this->assertDatabaseMissing('learning_items', ['id' => $item->id]);
    }

    public function test_assigning_a_path_enrols_in_every_course_and_completing_all_completes_the_path(): void
    {
        $a = $this->course('Course A');
        $b = $this->course('Course B');
        $path = $this->path([$a, $b]);
        $user = User::factory()->create();

        app(AssignmentService::class)->assign($path->item(), 'user', (string) $user->id, now()->addDays(10));

        $this->assertNotNull($user->isEnrolled($a->id));
        $this->assertNotNull($user->isEnrolled($b->id));
        $pathRecord = LearningRecord::where('user_id', $user->id)->where('learning_item_id', $path->item()->id)->firstOrFail();
        $this->assertSame('not_started', $pathRecord->status);

        complete_content($a->contents()->first(), $user);
        $user->complete_course($a->id);
        $this->assertSame(50, $pathRecord->fresh()->progress);
        $this->assertSame('in_progress', $pathRecord->fresh()->status);

        complete_content($b->contents()->first(), $user);
        $user->complete_course($b->id);
        $this->assertSame('completed', $pathRecord->fresh()->status);
        $this->assertSame(100, $pathRecord->fresh()->progress);
        $this->assertSame(1, Certificate::where('learning_item_id', $path->item()->id)->count());
    }

    public function test_learners_can_join_a_published_path_without_an_obligation(): void
    {
        $a = $this->course('Course A');
        $path = $this->path([$a]);
        $draft = $this->path([$a], 'draft');
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('paths.index'))->assertRedirect(route('enrolled_courses', ['tab' => 'paths']));   // learners find paths inside My learning
        $this->get(route('enrolled_courses', ['tab' => 'paths']))->assertOk()->assertSee('New joiner path');
        $this->post(route('paths.start', $path->id))->assertRedirect(route('paths.show', $path->id));

        $this->assertNotNull($user->isEnrolled($a->id));
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertNull(LearningRecord::where('user_id', $user->id)->first()->assignment_id);
        $this->get(route('paths.show', $path->id))->assertOk()->assertSee('Course A');
        $this->get(route('paths.show', $draft->id))->assertNotFound();
        $this->post(route('paths.start', $draft->id))->assertNotFound();
    }

    public function test_only_approvers_manage_paths(): void
    {
        Access::seed();
        $course = $this->course('Course A');
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        LearningItem::forCourse($course);

        $this->actingAs(User::factory()->create())->get(route('learning.paths'))->assertForbidden();

        $this->actingAs($lnd)->post(route('learning.paths.store'), ['title' => 'Leadership', 'company' => 'all'])->assertRedirect();
        $path = LearningPath::firstOrFail();
        $item = LearningItem::forCourse($course);
        $this->post(route('learning.paths.add', $path->id), ['learning_item_id' => $item->id])->assertSessionHasNoErrors();
        $this->post(route('learning.paths.add', $path->id), ['learning_item_id' => $path->item()->id])->assertSessionHasErrors('learning_item_id');   // only courses
        $this->post(route('learning.paths.update', $path->id), ['title' => 'Leadership', 'company' => 'all', 'status' => 'published'])->assertSessionHasNoErrors();
        $this->get(route('learning.paths.edit', $path->id))->assertOk()->assertSee('Course A');
        $this->assertSame('published', $path->item()->status);
    }

    public function test_paths_are_listed_by_company_and_l_and_d_sees_all_of_them(): void
    {
        Access::seed();
        $course = $this->course('Course A');
        $mine = $this->path([$course]);
        $mine->update(['title' => 'For SCOMM', 'company' => 'scomm']);
        $other = $this->path([$course]);
        $other->update(['title' => 'For STL', 'company' => 'stl']);
        $draft = $this->path([$course], 'draft');
        $draft->update(['title' => 'Still a draft', 'company' => 'all']);

        $learner = User::factory()->create(['company_name' => 'scomm']);
        $this->actingAs($learner)->get(route('enrolled_courses'))->assertOk()->assertSee('For SCOMM')->assertDontSee('For STL')->assertDontSee('Still a draft');
        $this->get(route('paths.show', $other->id))->assertNotFound();   // another company's path cannot be opened by id either

        // an L&D admin sees every path, drafts included, in Manage > L&D (My learning shows them only what a learner would see)
        $lnd = User::factory()->create(['company_name' => 'scomm']);
        $lnd->assignRole(Access::LND_ADMIN);
        $this->actingAs($lnd)->get(route('learning.paths'))->assertOk()->assertSee('For SCOMM')->assertSee('For STL')->assertSee('Still a draft');
        $this->get(route('enrolled_courses'))->assertOk()->assertSee('For SCOMM')->assertDontSee('For STL')->assertDontSee('Still a draft');
        $this->get(route('paths.show', $other->id))->assertOk();

        $noCompany = User::factory()->create(['company_name' => null]);
        $this->actingAs($noCompany)->get(route('enrolled_courses'))->assertOk()->assertDontSee('For SCOMM');
    }
}
