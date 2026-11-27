<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enroll;
use App\Models\Training\TrainingMailBatch;
use App\Models\Training\TrainingSession;
use App\Models\User;
use App\Support\Access;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
    }

    private function person(string $kind): User
    {
        $user = User::factory()->create($kind === 'admin' ? ['user_type' => User::ROLE_ADMIN] : ($kind === 'instructor' ? ['user_type' => User::ROLE_INSTRUCTOR] : []));
        Access::syncBaseRole($user);
        if ($kind === 'lnd') {
            $user->assignRole(Access::LND_ADMIN);
        }
        if ($kind === 'manager') {
            $user->assignRole(Access::MANAGER);
            User::factory()->create(['manager_id' => $user->id]);
        }

        return $user->fresh();
    }

    public function test_each_kind_of_person_gets_their_groups(): void
    {
        $this->assertSame([], Navigation::groups($this->person('learner')));
        $this->assertSame([], Navigation::groups($this->person('manager')));   // a team view only: no Manage menu
        $this->assertSame(['teach'], Navigation::groups($this->person('instructor')));
        $this->assertSame(['lnd'], Navigation::groups($this->person('lnd')));
        $this->assertSame(['teach', 'lnd', 'admin'], Navigation::groups($this->person('admin')));

        $both = $this->person('instructor');
        $both->assignRole(Access::LND_ADMIN);
        $this->assertSame(['teach', 'lnd'], Navigation::groups($both->fresh()));
    }

    public function test_lnd_manages_the_portal_content_but_not_admin_screens(): void
    {
        $lnd = $this->person('lnd');
        $routes = ['posts', 'pages', 'media_manager', 'category_index', 'admin_courses', 'create_post'];
        foreach ($routes as $name) {
            $this->actingAs($lnd)->get(route($name))->assertOk();
        }
        // the content screens live under Manage, with L&D tabs (not the admin ones); old admin addresses redirect
        $this->actingAs($lnd)->get('/manage/content/cms')->assertOk()->assertSee('L&amp;D', false)->assertSee(route('media_manager'), false)->assertDontSee(route('general_settings'), false);
        $this->get('/admin/cms')->assertRedirect('/manage/content/cms');
        // listed under L&D > Content, not under Admin
        $labels = collect(Navigation::items($lnd, 'lnd'))->where('section', 'content')->pluck('route')->all();
        $this->assertEqualsCanonicalizing(['admin_courses', 'posts', 'pages', 'media_manager', 'category_index'], $labels);
        // admin-only screens stay closed
        foreach (['admin', 'people', 'general_settings'] as $name) {
            $this->actingAs($lnd)->get(route($name))->assertRedirect(route('home'));
        }
        // other staff and learners are kept out of content
        $this->actingAs($this->person('instructor'))->get(route('posts'))->assertForbidden();
        $this->actingAs($this->person('learner'))->get(route('media_manager'))->assertForbidden();
        // admins keep it, now under L&D
        $this->actingAs($this->person('admin'))->get(route('posts'))->assertOk();
    }

    public function test_the_header_shows_manage_only_to_staff_with_their_columns(): void
    {
        $learner = $this->person('learner');
        $this->actingAs($learner)->get(route('home'))->assertOk()->assertDontSee('id="manage-panel"', false)->assertDontSee(route('manage', 'lnd'), false);

        $lnd = $this->person('lnd');
        $page = $this->actingAs($lnd)->get(route('home'))->assertOk();
        $page->assertSee('id="manage-panel"', false)->assertSee(route('manage', 'lnd'), false)->assertDontSee(route('manage', 'admin'), false)->assertDontSee(route('manage', 'teach'), false);
        $page->assertSee(route('learning.assignments'), false)->assertSee(route('sessions.reports'), false);

        $admin = $this->person('admin');
        $this->actingAs($admin)->get(route('home'))->assertSee(route('manage', 'teach'), false)->assertSee(route('manage', 'lnd'), false)->assertSee(route('manage', 'admin'), false);
    }

    public function test_the_avatar_menu_is_personal_only(): void
    {
        $admin = $this->person('admin');
        $html = $this->actingAs($admin)->get(route('home'))->getContent();
        preg_match('/<ul class="py-1 text-sm">(.*?)<\/ul>/s', $html, $m);

        $this->assertStringContainsString(route('profile_settings'), $m[1]);
        $this->assertStringContainsString('logout', $m[1]);
        foreach ([route('admin'), route('people'), route('learning.assignments'), route('learning.paths'), route('learning.reviews'), route('org.index')] as $moved) {
            $this->assertStringNotContainsString($moved, $m[1]);
        }
    }

    public function test_a_manager_keeps_the_team_view_in_the_avatar_menu(): void
    {
        $manager = $this->person('manager');

        $html = $this->actingAs($manager)->get(route('home'))->getContent();

        $this->assertStringContainsString(route('learning.team'), $html);
        $this->assertStringContainsString(route('learning.compliance'), $html);   // compliance for their team stays reachable
        $this->assertStringNotContainsString('id="manage-panel"', $html);
    }

    public function test_landing_pages_belong_to_their_group_only(): void
    {
        $lnd = $this->person('lnd');
        $learner = $this->person('learner');
        $instructor = $this->person('instructor');

        $this->actingAs($lnd)->get(route('manage', 'lnd'))->assertOk()->assertSee('Assign learning')->assertSee('Trainers')->assertSee('Manager e-mails')->assertSee('Courses waiting for approval');
        $this->actingAs($lnd)->get(route('manage', 'admin'))->assertNotFound();
        $this->actingAs($lnd)->get(route('manage', 'teach'))->assertNotFound();
        $this->actingAs($learner)->get(route('manage', 'lnd'))->assertNotFound();
        $this->actingAs($instructor)->get(route('manage', 'teach'))->assertOk()->assertSee('My courses in draft');
        $this->actingAs($instructor)->get(route('manage', 'lnd'))->assertNotFound();
        $this->actingAs($this->person('admin'))->get(route('manage', 'admin'))->assertOk()->assertSee('Settings')->assertSee('People without a manager');
        $this->get('/manage/other')->assertNotFound();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('manage', 'lnd'))->assertRedirect(route('login'));
    }

    public function test_the_counts_reflect_what_is_waiting(): void
    {
        $lnd = $this->person('lnd');
        $author = $this->person('instructor');
        $course = Course::factory()->create(['status' => 2, 'user_id' => $author->id]);
        Enroll::create(['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'status' => 'pending', 'enrolled_at' => now()]);
        TrainingMailBatch::create(['month' => '2027-01', 'status' => 'draft']);
        TrainingSession::create(['title' => 'No trainer', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addDays(3)]);

        $this->assertSame(1, Navigation::count($lnd, 'pending_courses'));
        $this->assertSame(1, Navigation::count($lnd, 'enrollment_requests'));
        $this->assertSame(1, Navigation::count($lnd, 'mail_drafts'));
        $this->assertSame(1, Navigation::count($lnd, 'no_trainer'));
        $this->assertSame(0, Navigation::count($lnd, 'overdue'));
        $this->assertSame(0, Navigation::count($lnd, 'unknown_key'));

        $this->actingAs($lnd)->get(route('manage', 'lnd'))->assertOk();
        $panel = collect(Navigation::panel($lnd, 'lnd'))->keyBy('route');
        $this->assertSame(1, $panel['learning.reviews']['count']);
    }

    public function test_every_item_points_to_a_real_route_with_a_known_gate(): void
    {
        $admin = $this->person('admin');
        $gates = ['@instructor', '@admin', '@reports', null, 'assignments.manage', 'courses.approve', 'reports.view', 'sessions.manage', 'content.manage', 'enrollments.approve'];
        $seen = 0;

        foreach (Navigation::GROUPS as $group) {
            foreach (Navigation::items($admin, $group) as $item) {
                $seen++;
                $this->assertTrue(Route::has($item['route']), "{$item['route']} is not a route");
                $this->assertContains($item['gate'] ?? null, $gates, "{$item['route']} has an unknown gate");
                $this->assertNotSame('', trim((string) $item['label']));
                $this->assertContains($item['section'], ['courses', 'learners', 'feedback', 'learning', 'people', 'sessions', 'overview', 'content', 'system']);
            }
            $this->assertLessThanOrEqual(Navigation::PANEL_MAX, count(Navigation::panel($admin, $group)));
            $this->assertNotEmpty(Navigation::quickActions($admin, $group), "{$group} has no quick actions");
        }
        $this->assertGreaterThan(25, $seen);
    }

    public function test_a_learner_never_gets_a_staff_item(): void
    {
        $learner = $this->person('learner');

        foreach (Navigation::GROUPS as $group) {
            $this->assertSame([], Navigation::items($learner, $group));
        }
    }

    public function test_the_session_pages_no_longer_carry_the_staff_buttons_but_their_routes_work(): void
    {
        $lnd = $this->person('lnd');

        $html = $this->actingAs($lnd)->get(route('sessions.index'))->assertOk()->getContent();
        $body = substr($html, strpos($html, '<main') ?: 0);
        foreach ([route('sessions.trainers'), route('sessions.questions'), route('sessions.manager_mail'), route('sessions.create')] as $moved) {
            $this->assertStringNotContainsString('href="'.$moved.'"', substr($body, strpos($body, '</header>') ?: 0));
        }
        foreach ([route('sessions.trainers'), route('sessions.questions'), route('sessions.manager_mail'), route('sessions.create'), route('sessions.reports')] as $url) {
            $this->actingAs($lnd)->get($url)->assertOk();
        }
    }

    public function test_the_admin_menu_follows_the_registry(): void
    {
        $admin = $this->person('admin');

        $this->actingAs($admin)->get(route('manage', 'admin'))->assertOk()->assertSee(route('general_settings'), false)->assertDontSee(route('category_index'), false)->assertSee('Unpublished courses')->assertSee('People');
        $this->get(route('admin'))->assertRedirect('/manage/admin');   // one admin home
        $this->actingAs($this->person('lnd'))->get(route('manage', 'lnd'))->assertOk()->assertSee('Enrolments this month');
        $this->get(route('posts'))->assertOk()->assertSee(route('category_index'), false);   // content tabs live under L&D
    }

    public function test_the_header_does_not_add_queries_per_item(): void
    {
        $admin = $this->person('admin');
        $page = route('profile_settings');   // a light page, so the number is the header's
        $this->actingAs($admin)->get($page)->assertOk();   // warm
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($page)->assertOk();
        $cold = count(DB::getQueryLog());
        DB::flushQueryLog();
        $this->get($page)->assertOk();
        $warm = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(40, $cold);
        $this->assertLessThan($cold, $warm);   // counters come from the cache the second time
    }

    public function test_my_learning_is_in_the_header_only_and_paths_live_inside_it(): void
    {
        $learner = $this->person('learner');
        $html = $this->actingAs($learner)->get(route('home'))->getContent();
        preg_match('/<ul class="py-1 text-sm">(.*?)<\/ul>/s', $html, $menu);

        $this->assertStringNotContainsString(route('enrolled_courses'), $menu[1]);   // not in the avatar menu
        $this->assertStringContainsString('href="'.route('enrolled_courses').'"', $html);   // but in the header
        $this->assertStringNotContainsString('href="'.route('paths.index').'"', $html);   // no separate Learning paths link
        $this->actingAs($learner)->get(route('enrolled_courses', ['tab' => 'paths']))->assertOk()->assertSee('Learning paths');
    }

    public function test_path_management_is_in_manage_not_in_the_learner_pages(): void
    {
        $lnd = $this->person('lnd');

        $this->assertContains(route('learning.paths'), collect(Navigation::items($lnd, 'lnd'))->pluck('href')->all());
        $page = $this->actingAs($lnd)->get(route('enrolled_courses', ['tab' => 'paths']))->assertOk()->getContent();
        $this->assertStringNotContainsString('href="'.route('learning.paths').'"', substr($page, strpos($page, '</header>')));
    }

    public function test_surveys_and_the_transcript_are_tabs_of_my_learning_not_separate_buttons(): void
    {
        $learner = $this->person('learner');

        $page = $this->actingAs($learner)->get(route('enrolled_courses'))->assertOk();
        $page->assertSee('Surveys')->assertSee('Transcript')->assertDontSee('href="'.route('transcript').'"', false)->assertDontSee('href="'.route('sessions.surveys').'"', false);
        $this->actingAs($learner)->get(route('enrolled_courses', ['tab' => 'surveys']))->assertOk()->assertSee('No surveys right now.');
        $this->actingAs($learner)->get(route('enrolled_courses', ['tab' => 'transcript']))->assertOk()->assertSee('Download PDF')->assertSee('You have not completed anything yet.');

        // the old addresses lead to the tabs; the PDF is still a download
        $this->get(route('transcript'))->assertRedirect(route('enrolled_courses', ['tab' => 'transcript']));
        $this->get(route('sessions.surveys'))->assertRedirect(route('enrolled_courses', ['tab' => 'surveys']));
        $this->get(route('transcript', ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
