<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Post;
use App\Models\Review;
use App\Models\Training\TrainingSession;
use App\Models\User;
use App\Services\Home\HomeBanner;
use App\Services\Home\HomeWidgets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeBannerTest extends TestCase
{
    use RefreshDatabase;

    private function rich(): User
    {
        $users = User::factory()->count(6)->create(['company_name' => 'scomm']);
        $me = $users[0];
        $course = Course::factory()->create(['status' => 1, 'title' => 'Banner course', 'company' => 'all']);
        $item = LearningItem::forCourse($course);
        foreach ($users->take(3) as $u) {
            LearningRecord::create(['user_id' => $u->id, 'learning_item_id' => $item->id, 'status' => 'completed', 'progress' => 100, 'completed_at' => now()]);
        }
        foreach ($users as $u) {
            Enroll::create(['user_id' => $u->id, 'course_id' => $course->id, 'status' => 'success', 'enrolled_at' => now()->subDay()]);
        }
        foreach ($users->take(3) as $i => $u) {
            Review::create(['user_id' => $u->id, 'course_id' => $course->id, 'review_id' => 0, 'review' => 'A really useful course that I would recommend to every colleague.', 'rating' => 5, 'status' => 1]);
        }
        Post::create(['user_id' => $me->id, 'title' => 'Big news story', 'slug' => 'big-news', 'post_content' => '<p>All about it</p>', 'type' => 'post', 'status' => 1]);
        TrainingSession::create(['title' => 'Banner session', 'mode' => 'offline', 'status' => 'published', 'location' => 'Hall B', 'starts_at' => now()->addDays(2)->setTime(10, 0), 'ends_at' => now()->addDays(2)->setTime(12, 0)]);

        return $me;
    }

    public function test_the_banner_always_has_a_welcome_and_adds_a_slide_for_what_there_is_to_show(): void
    {
        $lonely = User::factory()->create(['name' => 'Rima Khan']);
        $slides = app(HomeBanner::class)->slides($lonely, [], ['streak' => 0, 'due' => 0]);
        $this->assertSame(['welcome'], array_column($slides, 'key'));
        $this->assertStringContainsString('Rima', $slides[0]['title']);

        $me = $this->rich();
        $widgets = app(HomeWidgets::class)->for($me);
        $slides = app(HomeBanner::class)->slides($me, $widgets, ['streak' => 3, 'due' => 2]);

        $this->assertSame(['welcome', 'session', 'pulse', 'course', 'news'], array_column($slides, 'key'));   // five at most
        $this->assertStringContainsString('3 weeks in a row', $slides[0]['text']);
        $this->assertStringContainsString('2 items due', $slides[0]['text']);
        $this->assertSame('Banner session', $slides[1]['title']);
        $this->assertSame(3, $slides[2]['stat']['value']);   // courses completed this month
        $this->assertSame('#pulse', $slides[2]['cta']['href']);
        $this->assertSame('Banner course', $slides[3]['title']);
    }

    public function test_the_banner_is_an_accessible_carousel_that_names_every_slide_and_control(): void
    {
        $me = $this->rich();

        $html = $this->actingAs($me)->get(route('home'))->assertOk()->getContent();
        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xp = new \DOMXPath($doc);

        $region = $xp->query('//section[@role="region" and @aria-roledescription="carousel"]')->item(0);
        $this->assertNotNull($region);
        $this->assertGreaterThanOrEqual(3, $xp->query('.//article[@role="group" and @aria-roledescription="slide"]', $region)->length);
        $this->assertSame(1, $xp->query('//h1')->length, 'exactly one page heading, in the first slide');
        foreach (['Previous slide', 'Next slide'] as $label) {
            $this->assertNotNull($xp->query('.//button[@aria-label="'.$label.'"]', $region)->item(0), "{$label} button");
        }
        $this->assertNotNull($xp->query('.//button[@role="tab"]', $region)->item(0));
        // every slide has one call to action that goes somewhere
        foreach ($xp->query('.//article//a[contains(@class, "rounded-full")]', $region) as $cta) {
            $this->assertNotSame('', $cta->getAttribute('href'));
        }
    }

    public function test_the_branding_band_renders_final_numbers_for_everyone_and_marks_them_for_animation(): void
    {
        $me = $this->rich();

        $html = $this->actingAs($me)->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('id="pulse"', $html);
        $this->assertStringContainsString('Learning is on the move', $html);
        $this->assertStringContainsString('x-data="countUp(3)"', $html);   // courses completed: the number counts up to its final value
        $this->assertStringContainsString('>3</span>', $html);   // and the server already prints that value
        $this->assertStringContainsString('x-reveal', $html);
        $this->assertStringContainsString('hm-ring', $html);   // each figure sits in a ring that draws itself
        $this->assertStringContainsString('#00517d', $html);   // SComm brand colours
        $this->assertStringNotContainsString('hm-bar-fill', $html);
    }

    public function test_the_motion_is_only_defined_for_people_who_have_not_asked_for_less(): void
    {
        $css = file_get_contents(resource_path('css/summit.css'));
        $js = file_get_contents(resource_path('js/summit/home.js'));

        $this->assertStringContainsString('@media (prefers-reduced-motion: no-preference)', $css);
        // every animated rule sits inside that media query
        $outside = preg_replace('/@media \(prefers-reduced-motion: no-preference\) \{.*\n\}\n?$/s', '', substr($css, strpos($css, 'Home: banner')));
        $this->assertStringNotContainsString('animation:', preg_replace('/@keyframes[^{]+\{(?:[^{}]|\{[^{}]*\})*\}/', '', $outside));
        $this->assertStringContainsString("matchMedia('(prefers-reduced-motion: reduce)')", $js);
        $this->assertStringContainsString('playing: !reduced()', $js);   // no auto-advance either
    }
}
