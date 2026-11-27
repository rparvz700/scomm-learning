<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CourseFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_edit_enrolment_drip_and_publish_forms(): void
    {
        $owner = User::factory()->instructor()->create();
        $parent = Category::create(['category_name' => 'Compliance', 'slug' => 'compliance', 'category_id' => 0, 'step' => 0, 'status' => 1]);
        $topic = Category::create(['category_name' => 'Conduct', 'slug' => 'conduct', 'category_id' => $parent->id, 'step' => 1, 'status' => 1]);

        $this->actingAs($owner)->get(route('create_course'))->assertOk()->assertSee(__('ui.inst.course_title'));
        $this->post(route('create_course'), ['title' => 'Conduct 101', 'category_id' => $parent->id, 'topic_id' => $topic->id, 'level' => 1])->assertRedirect();
        $course = Course::where('title', 'Conduct 101')->firstOrFail();

        $this->get(route('edit_course_information', $course->id))->assertOk()->assertSee('Conduct 101');
        $this->post(route('edit_course_information', $course->id), ['title' => 'Conduct 102', 'category_id' => $parent->id, 'topic_id' => $topic->id, 'level' => 2, 'description' => '<p>About</p><script>x()</script>', 'save' => 'save_next'])->assertRedirect(route('edit_course_curriculum', $course->id));
        $this->assertSame('Conduct 102', $course->fresh()->title);
        $this->assertStringNotContainsString('script', $course->fresh()->description);

        $this->get(route('edit_course_enrollment', $course->id))->assertOk();
        $this->post(route('edit_course_enrollment', $course->id), ['require_approval' => 1])->assertRedirect();
        $this->assertTrue($course->fresh()->require_approval);

        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Week 1', 'sort_order' => 1]);
        $this->get(route('edit_course_drip', $course->id))->assertOk()->assertSee('Week 1');
        $this->post(route('edit_course_drip', $course->id), ['section' => [$section->id => ['unlock_days' => 7]]])->assertRedirect();
        $this->assertSame(7, (int) $section->fresh()->unlock_days);

        $this->get(route('publish_course', $course->id))->assertOk()->assertSee(__('ui.inst.submit_review'));
        $this->get(route('edit_course_curriculum', $course->id))->assertRedirect(route('studio.outline', $course->id));
        $this->get(route('my_courses'))->assertRedirect(route('studio.index'));
    }

    public function test_other_instructors_cannot_open_the_forms_and_thumbnail_upload_checks_the_file(): void
    {
        $owner = User::factory()->instructor()->create();
        $other = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);

        $this->actingAs($other)->get(route('edit_course_information', $course->id))->assertForbidden();
        $this->get(route('edit_course_enrollment', $course->id))->assertForbidden();
        $this->get(route('edit_course_drip', $course->id))->assertForbidden();

        $this->postJson(route('studio.image'), ['file' => UploadedFile::fake()->image('cover.png', 600, 340)])->assertOk()->assertJsonStructure(['id', 'url']);
        $this->postJson(route('studio.image'), ['file' => UploadedFile::fake()->create('evil.php', 5, 'text/x-php')])->assertStatus(422);
    }

    public function test_the_course_tab_bar_with_information_is_on_the_outline_the_hub_and_the_forms(): void
    {
        $owner = User::factory()->instructor()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $course->instructors()->syncWithoutDetaching([$owner->id => ['added_at' => now()]]);
        $this->actingAs($owner);

        foreach ([route('studio.outline', $course->id), route('studio.course', $course->id), route('edit_course_enrollment', $course->id)] as $url) {
            $this->get($url)->assertOk()->assertSee(route('edit_course_information', $course->id))->assertSee(__('ui.inst.tab_info'));
        }
        $this->get(route('studio.index'))->assertOk()->assertSee(route('edit_course_information', $course->id));
    }
}
