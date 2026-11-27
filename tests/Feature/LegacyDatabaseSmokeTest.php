<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Course;
use App\Models\User;
use Tests\TestCase;

/**
 * Opt-in check against a database restored from the old production dump, after
 * "php artisan migrate" has upgraded it. It never writes anything.
 *
 *   DB_CONNECTION=mysql DB_DATABASE=lms_legacy_check LMS_LEGACY_SMOKE=1 php artisan test --filter=LegacyDatabaseSmokeTest
 */
class LegacyDatabaseSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! env('LMS_LEGACY_SMOKE')) {
            $this->markTestSkipped('Set LMS_LEGACY_SMOKE=1 and point DB_* at a migrated copy of the old database.');
        }
    }

    private function assertPagesRender(User $user, array $urls): void
    {
        $this->actingAs($user);

        foreach ($urls as $url) {
            $response = $this->get($url);
            $this->assertLessThan(500, $response->getStatusCode(), "{$url} => {$response->getStatusCode()} ".($response->exception?->getMessage()));
        }
    }

    public function test_pages_render_with_production_data(): void
    {
        $course = Course::where('status', 1)->whereHas('contents')->firstOrFail();
        $lecture = Content::where('course_id', $course->id)->where('item_type', 'lecture')->first();
        $enrolled = User::whereHas('enrolls', fn ($q) => $q->where('courses.id', $course->id))->where('active_status', 1)->firstOrFail();

        $urls = ['/', '/courses', '/featured-courses', '/popular-courses', '/topics', '/dashboard', '/dashboard/enrolled-courses',
            '/dashboard/wishlist', '/dashboard/reviews-i-wrote', '/dashboard/my-quiz-attempts', '/dashboard/settings', '/courses/'.$course->slug];
        if ($lecture) {
            $urls[] = '/courses/'.$course->slug.'/lecture/'.$lecture->id;
        }
        foreach (Content::where('course_id', $course->id)->whereIn('item_type', ['quiz', 'assignment'])->limit(2)->get() as $item) {
            $urls[] = '/courses/'.$course->slug.'/'.$item->item_type.'/'.$item->id;
        }

        // Make sure the student is not bounced to the "choose a password" page.
        $enrolled->first_login_success = true;
        $this->assertPagesRender($enrolled, $urls);

        $instructor = $course->author ?? User::instructor()->firstOrFail();
        $this->assertPagesRender($instructor, ['/dashboard/my-courses', "/dashboard/courses/{$course->id}/information",
            "/dashboard/courses/{$course->id}/curriculum", "/dashboard/courses/{$course->id}/enrollment", '/dashboard/courses-has-quiz', '/dashboard/assignments']);

        $admin = User::where('user_type', User::ROLE_ADMIN)->firstOrFail();
        $this->assertPagesRender($admin, ['/admin', '/manage/content/courses', '/admin/users', '/manage/content/categories', '/manage/content/media_manager', '/manage/content/cms']);
    }
}
