<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_every_admin_screen_renders_for_admins_only(): void
    {
        $admin = $this->admin();
        $post = Post::create(['title' => 'Welcome', 'slug' => 'welcome', 'type' => 'post', 'status' => 1, 'post_content' => '<p>Hi</p>', 'user_id' => $admin->id]);
        $page = Post::create(['title' => 'Privacy', 'slug' => 'privacy', 'type' => 'page', 'status' => 1, 'post_content' => '<p>Policy</p>', 'user_id' => $admin->id]);
        $cat = Category::create(['category_name' => 'Compliance', 'slug' => 'compliance', 'category_id' => 0, 'step' => 0, 'status' => 1]);

        $routes = [route('manage', 'admin'), route('admin_courses'), route('category_index'), route('category_create'), route('category_edit', $cat->id), route('posts'), route('create_post'), route('edit_post', $post->id), route('pages'), route('create_page'), route('edit_page', $page->id), route('general_settings'), route('lms_settings'), route('add_user'), route('change_password'), route('media_manager'), route('people')];

        foreach ($routes as $url) {
            $turnedAway = $this->actingAs(User::factory()->create())->get($url);   // learners are turned away
            $this->assertTrue($turnedAway->isRedirect() || in_array($turnedAway->status(), [403, 404], true), $url);
        }
        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get(route('users'))->assertRedirect(route('people'));
        $this->get(route('edit_post', $page->id))->assertNotFound();   // a page is not a post
        $this->get(route('edit_post', 9999))->assertNotFound();
    }

    public function test_bulk_actions_work_by_post_only(): void
    {
        $admin = $this->admin();
        $a = Course::factory()->create(['status' => 1]);
        $b = Course::factory()->create(['status' => 1]);
        $this->actingAs($admin);

        // a link someone sends an admin must never change anything
        $this->get(route('admin_courses', ['bulk_action_btn' => 'delete', 'bulk_ids' => [$a->id]]))->assertOk();
        $this->assertNotNull(Course::find($a->id));

        $this->post(route('admin_courses'), ['bulk_action_btn' => 'update_status', 'status' => 4, 'bulk_ids' => [$a->id]])->assertRedirect();
        $this->assertSame(4, $a->fresh()->status);
        $this->post(route('admin_courses'), ['bulk_action_btn' => 'mark_as_featured', 'bulk_ids' => [$b->id]]);
        $this->post(route('admin_courses'), ['bulk_action_btn' => 'mark_as_feature', 'bulk_ids' => [$b->id]]);
        $this->assertSame(1, (int) $b->fresh()->is_featured);
        $this->post(route('admin_courses'), ['bulk_action_btn' => 'delete', 'bulk_ids' => [$a->id]]);
        $this->assertNull(Course::find($a->id));

        $post = Post::create(['title' => 'T', 'slug' => 't', 'type' => 'post', 'status' => 1, 'post_content' => 'x', 'user_id' => $admin->id]);
        $this->get(route('posts', ['bulk_action_btn' => 'delete', 'bulk_ids' => [$post->id]]));
        $this->assertNotNull(Post::find($post->id));
        $this->post(route('posts'), ['bulk_action_btn' => 'delete', 'bulk_ids' => [$post->id]]);
        $this->assertNull(Post::find($post->id));
    }

    public function test_categories_posts_pages_and_settings_can_be_saved(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('category_create'), ['category_name' => 'Safety', 'status' => 1, 'icon_class' => 'la-shield'])->assertSessionHasNoErrors();
        $parent = Category::where('category_name', 'Safety')->firstOrFail();
        $this->post(route('category_create'), ['category_name' => 'Fire', 'parent' => $parent->id, 'status' => 1])->assertSessionHasNoErrors();
        $this->post(route('category_create'), ['category_name' => 'Bad', 'icon_class' => '"><script>'])->assertSessionHasErrors('icon_class');
        $this->post(route('category_create'), ['category_name' => 'Orphan', 'parent' => 9999])->assertSessionHasErrors('parent');
        $this->post(route('category_edit', $parent->id), ['category_name' => 'Safety', 'parent' => $parent->id])->assertSessionHasErrors('parent');   // not its own parent
        $this->get(route('category_index'))->assertOk()->assertSee('Safety')->assertSee('Fire');

        $this->post(route('create_post'), ['title' => 'News', 'post_content' => '<p>Big</p><script>x()</script>'])->assertRedirect(route('posts'));
        $this->post(route('create_page'), ['title' => 'Terms', 'post_content' => '<p>Rules</p>'])->assertRedirect(route('pages'));
        $post = Post::where('title', 'News')->firstOrFail();
        $this->assertStringNotContainsString('script', $post->post_content);
        $this->get(route('posts'))->assertOk()->assertSee('News');

        $this->post(route('save_settings'), ['site_title' => 'Summit Learning', 'default_timezone' => 'Asia/Dhaka'])->assertSessionHasNoErrors();
        $this->get(route('general_settings'))->assertOk()->assertSee('Summit Learning');
        $this->post(route('save_settings'), ['default_timezone' => 'Nowhere/Land'])->assertSessionHasErrors('default_timezone');
        $this->post(route('save_settings'), ['lms_settings' => ['instructor_can_publish_course' => 1]])->assertSessionHasNoErrors();
        $this->assertSame(1, (int) get_option('lms_settings.instructor_can_publish_course'));
        $this->get(route('lms_settings'))->assertOk();
    }

    public function test_users_can_be_created_and_blocked_from_the_people_screen(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post(route('add_user'), ['name' => 'New Person', 'email' => 'new@example.com', 'user_type' => 'instructor', 'password' => 'long-enough-1'])->assertRedirect(route('users'));
        $person = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('instructor', $person->user_type);

        $this->get(route('people'))->assertOk()->assertSee('New Person')->assertSee(__('ui.admin.block'));
        $this->post(route('user_block_unblock'), ['user_id' => $person->id])->assertRedirect();
        $this->assertSame(User::STATUS_BLOCKED, $person->fresh()->active_status);
        $this->get(route('people'))->assertSee(__('ui.admin.unblock'));
    }

    public function test_media_manager_lists_and_updates_files(): void
    {
        $admin = $this->admin();
        $media = Media::create(['user_id' => $admin->id, 'name' => 'logo.png', 'slug_ext' => 'logo.png', 'mime_type' => 'image/png', 'file_size' => '1200']);

        $this->actingAs($admin)->get(route('media_manager'))->assertOk()->assertSee('logo.png');
        $this->postJson(route('media_update'), ['media_id' => $media->id, 'title' => 'Our logo', 'alt_text' => 'Summit logo'])->assertJson(['success' => true]);
        $this->assertSame('Summit logo', $media->fresh()->alt_text);
    }
}
