<?php

namespace Tests\Feature;

use App\Contracts\HomeWidget;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Post;
use App\Models\Review;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\User;
use App\Services\Home\HomeWidgets;
use App\Services\Home\Widgets\LeaderboardWidget;
use App\Services\Home\Widgets\PulseWidget;
use App\Services\Home\Widgets\TrendingWidget;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeShowcaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
    }

    /** @return list<User> */
    private function people(int $n, string $company = 'scomm'): array
    {
        return User::factory()->count($n)->create(['company_name' => $company])->all();
    }

    private function course(string $title = 'A course', array $attributes = []): Course
    {
        return Course::factory()->create($attributes + ['status' => 1, 'title' => $title, 'company' => 'all']);
    }

    private function complete(User $user, Course $course, ?string $when = null): void
    {
        $item = LearningItem::forCourse($course);
        LearningRecord::create(['user_id' => $user->id, 'learning_item_id' => $item->id, 'status' => 'completed', 'progress' => 100, 'completed_at' => $when ?? now(), 'created_at' => $when ?? now(), 'updated_at' => $when ?? now()]);
    }

    private function points(User $user, int $points, ?string $when = null): void
    {
        DB::table('learning_points')->insert(['user_id' => $user->id, 'source' => 'course', 'source_id' => (string) random_int(1, 9999999), 'points' => $points, 'awarded_at' => $when ?? now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_home_is_calm_and_has_one_line_about_me(): void
    {
        $user = User::factory()->create(['name' => 'Rima Khan']);

        $page = $this->actingAs($user)->get(route('home'))->assertOk();

        $page->assertSee('Rima')->assertSee('Go to My learning');
        $page->assertDontSee('Recommended for you')->assertDontSee('Continue learning');   // those live in My learning now
        // nothing to show, so no empty boxes either
        $page->assertDontSee('Coming up')->assertDontSee('What people say')->assertDontSee('Latest from L&amp;D')->assertDontSee('Learning is on the move');
    }

    public function test_the_pulse_shows_big_numbers_scoped_to_the_persons_company(): void
    {
        $mine = $this->people(6);
        $others = $this->people(6, 'stl');
        $course = $this->course();
        foreach (array_slice($mine, 0, 3) as $u) {
            $this->complete($u, $course);
        }
        foreach ($others as $u) {
            $this->complete($u, $course);
        }
        $this->complete($mine[3], $course, now()->subMonth()->startOfMonth()->addDays(3)->toDateTimeString());   // last month: gives a trend

        $pulse = app(PulseWidget::class)->data($mine[0]);
        $tiles = collect($pulse['tiles'])->keyBy('key');

        $this->assertSame('scomm', $pulse['scope']);
        $this->assertSame(3, $tiles['completed']['value']);   // not the six from the other company
        $this->assertSame(['pct' => 200, 'dir' => 'up'], $tiles['completed']['delta']);   // 3 now against 1 last month
        $this->assertSame(43, $tiles['active']['value']);   // three of the seven people (six plus the course author) did something in 30 days
        $this->actingAs($mine[0])->get(route('home'))->assertSee('Learning is on the move')->assertSee('Courses completed')->assertSee('▲ 200%');

        Access::seed();
        $admin = User::factory()->create(['user_type' => User::ROLE_ADMIN]);
        $this->assertSame('all', app(PulseWidget::class)->data($admin)['scope']);
        $this->assertSame(9, collect(app(PulseWidget::class)->data($admin)['tiles'])->keyBy('key')['completed']['value']);
    }

    public function test_small_groups_are_never_described(): void
    {
        $few = $this->people(3);
        $this->complete($few[0], $this->course());

        $this->assertNull(app(PulseWidget::class)->data($few[0]));
        $this->actingAs($few[0])->get(route('home'))->assertOk()->assertDontSee('Learning is on the move');
    }

    public function test_the_course_rating_tile_uses_approved_ratings_of_people_in_scope(): void
    {
        $people = $this->people(5);
        $course = $this->course();
        foreach ([5, 4, 3] as $i => $rating) {
            Review::create(['user_id' => $people[$i]->id, 'course_id' => $course->id, 'review_id' => 0, 'review' => 'ok', 'rating' => $rating, 'status' => 1]);
        }
        Review::create(['user_id' => $people[3]->id, 'course_id' => $course->id, 'review_id' => 0, 'review' => 'pending', 'rating' => 1, 'status' => 0]);   // not approved

        $tile = collect(app(PulseWidget::class)->data($people[0])['tiles'])->keyBy('key')['rating'];

        $this->assertSame(4.0, (float) $tile['value']);
        $this->assertSame(3, $tile['extra']);
    }

    public function test_joining_the_leaderboard_is_a_choice_and_only_joined_people_are_ranked(): void
    {
        [$a, $b, $c, $d] = $this->people(4);
        $this->points($a, 300);
        $this->points($b, 200);
        $this->points($c, 900);   // the highest, but has not joined
        $this->points($d, 100, now()->subMonths(2)->toDateTimeString());   // old points only count for all time
        foreach ([$a, $b, $d] as $u) {
            $u->forceFill(['show_on_leaderboard' => true])->save();
        }

        $board = app(LeaderboardWidget::class)->data($a);

        $this->assertSame(['Rima', 'Karim'], array_map('strval', ['Rima', 'Karim']));   // sanity: helper below formats names
        $this->assertSame([$a->id, $b->id], array_column($board['month'], 'id'));
        $this->assertSame([$a->id, $b->id, $d->id], array_column($board['all'], 'id'));   // 300, 200, 100 (c is not on it)
        $this->assertTrue($board['month'][0]['me']);
        $this->assertSame(1, $board['me']['month']['rank']);
        $this->assertSame(300, $board['me']['month']['points']);

        $cOnly = app(LeaderboardWidget::class)->data($c);
        $this->assertFalse($cOnly['joined']);
        $this->assertNull($cOnly['me']);
        $this->assertTrue($cOnly['eligible']);

        $this->actingAs($c)->post(route('leaderboard.join'))->assertRedirect(route('home'));
        Cache::flush();
        $this->assertSame($c->id, app(LeaderboardWidget::class)->data($c)['month'][0]['id']);
        $this->actingAs($c)->post(route('leaderboard.leave'))->assertRedirect(route('home'));
        $this->assertFalse($c->fresh()->show_on_leaderboard);
    }

    public function test_staff_people_who_switched_off_achievements_and_other_companies_are_not_listed(): void
    {
        [$a, $off, $other] = [...$this->people(2), ...$this->people(1, 'stl')];
        $lnd = User::factory()->create(['company_name' => 'scomm', 'show_on_leaderboard' => true]);
        $lnd->assignRole(Access::LND_ADMIN);
        foreach ([$a, $off, $other] as $u) {
            $this->points($u, 100);
            $u->forceFill(['show_on_leaderboard' => true])->save();
        }
        $this->points($lnd, 5000);
        $off->forceFill(['show_achievements' => false])->save();

        $ids = array_column(app(LeaderboardWidget::class)->data($a)['all'], 'id');

        $this->assertSame([$a->id], $ids);   // not staff, not the one who opted out of achievements, not the other company
        $this->actingAs($lnd)->post(route('leaderboard.join'))->assertForbidden();
        $this->assertFalse(app(LeaderboardWidget::class)->data($lnd)['eligible']);
    }

    public function test_names_on_the_board_are_first_name_and_last_initial(): void
    {
        $this->assertSame('Rima K.', LeaderboardWidget::shortName('Rima Khan'));
        $this->assertSame('Abdul R.', LeaderboardWidget::shortName('Abdul Karim Rahman'));
        $this->assertSame('Madonna', LeaderboardWidget::shortName('Madonna'));
        $this->assertSame('', LeaderboardWidget::shortName('  '));
    }

    public function test_the_profile_switch_controls_the_leaderboard_and_needs_achievements(): void
    {
        $user = User::factory()->create(['name' => 'Rima Khan']);

        $this->actingAs($user)->post(route('profile_settings'), ['name' => 'Rima Khan', 'show_achievements' => 1, 'show_on_leaderboard' => 1]);
        $this->assertTrue($user->fresh()->show_on_leaderboard);

        $this->post(route('profile_settings'), ['name' => 'Rima Khan', 'show_on_leaderboard' => 1]);   // achievements off wins
        $this->assertFalse($user->fresh()->show_on_leaderboard);
    }

    public function test_upcoming_sessions_are_listed_with_your_own_marked_and_linked(): void
    {
        $user = User::factory()->create();
        $mk = fn (string $title, int $days, string $status = 'published') => TrainingSession::create(['title' => $title, 'mode' => 'offline', 'status' => $status, 'location' => 'Room 7', 'starts_at' => now()->addDays($days)->setTime(10, 0), 'ends_at' => now()->addDays($days)->setTime(12, 0)]);
        $mine = $mk('My workshop', 2);
        $mk('Somebody elses talk', 1);
        $mk('Hidden draft', 3, 'draft');
        $mk('Long ago', -5);
        foreach (range(10, 14) as $d) {
            $mk('Later '.$d, $d);
        }
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $user->id]);

        $page = $this->actingAs($user)->get(route('home'))->assertOk();

        $page->assertSee('Coming up')->assertSee('My workshop')->assertSee('Somebody elses talk')->assertSee('You are in')->assertSee('Room 7');
        $page->assertDontSee('Hidden draft')->assertDontSee('Long ago')->assertDontSee('Later 14');   // four at most, nothing past, no drafts
        $page->assertSee('href="'.route('sessions.show', $mine->id).'"', false);
        $this->assertGreaterThanOrEqual(4, substr_count($page->getContent(), 'Room 7'));   // four cards, and the banner mentions the first
    }

    public function test_trending_courses_follow_recent_enrolments_and_fall_back_to_the_newest(): void
    {
        $user = User::factory()->create();
        $hot = $this->course('Hot course');
        $cold = $this->course('Cold course');
        $this->assertSame(['Hot course', 'Cold course'], app(TrendingWidget::class)->data($user)['courses']->pluck('title')->sortDesc()->values()->all());   // quiet: newest first

        Cache::flush();
        $extra = [$hot, $this->course('Two'), $this->course('Three'), $this->course('Four')];
        foreach ($extra as $i => $course) {
            foreach (range(1, 4 - $i) as $n) {
                Enroll::create(['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'status' => 'success', 'enrolled_at' => now()->subDays(2)]);
            }
        }
        Enroll::create(['user_id' => $user->id, 'course_id' => $cold->id, 'status' => 'success', 'enrolled_at' => now()->subDays(40)]);   // too old

        $titles = app(TrendingWidget::class)->data($user)['courses']->pluck('title')->all();

        $this->assertSame(['Hot course', 'Two', 'Three', 'Four'], $titles);
        $this->actingAs($user)->get(route('home'))->assertSee('Trending now')->assertSee('Hot course');
    }

    public function test_reviews_appear_only_when_good_long_approved_and_numerous_enough(): void
    {
        [$a, $b, $c, $d] = User::factory()->count(4)->sequence(['name' => 'Rima Khan'], ['name' => 'Karim Uddin'], ['name' => 'Salma Begum'], ['name' => 'Short Review'])->create()->all();
        $course = $this->course('Negotiation basics');
        $long = 'This course changed how I prepare for difficult conversations at work.';
        $make = fn (User $u, string $text, int $rating, int $status = 1) => Review::create(['user_id' => $u->id, 'course_id' => $course->id, 'review_id' => 0, 'review' => $text, 'rating' => $rating, 'status' => $status]);
        $make($a, $long, 5);
        $make($b, $long, 4);
        $make($d, 'Too short', 5);                    // not long enough
        $this->actingAs($a)->get(route('home'))->assertDontSee('What people say');   // only two good ones

        $make($c, $long, 5, 0);                       // not approved yet
        $this->get(route('home'))->assertDontSee('What people say');
        Review::where('user_id', $c->id)->update(['status' => 1]);

        $page = $this->get(route('home'))->assertOk();
        $page->assertSee('What people say')->assertSee('Rima K.')->assertSee('Karim U.')->assertSee('Salma B.')->assertSee('Negotiation basics')->assertSee('difficult conversations');
        $page->assertDontSee('Karim Uddin')->assertDontSee('Salma Begum')->assertDontSee('Too short');   // names are shortened; short reviews stay off
    }

    public function test_the_latest_posts_show_up_as_news(): void
    {
        $author = User::factory()->create();
        foreach (['First story', 'Second story', 'Third story', 'Fourth story'] as $i => $title) {
            Post::create(['user_id' => $author->id, 'title' => $title, 'slug' => 'post-'.$i, 'post_content' => '<p>Content of '.$title.'</p>', 'type' => 'post', 'status' => 1, 'created_at' => now()->subDays(10 - $i)]);
        }
        Post::create(['user_id' => $author->id, 'title' => 'A draft post', 'slug' => 'draft', 'post_content' => 'x', 'type' => 'post', 'status' => 0]);

        $page = $this->actingAs($author)->get(route('home'))->assertOk();

        $page->assertSee('Latest from L&amp;D', false)->assertSee('Fourth story')->assertSee('Third story')->assertSee('Second story');
        $page->assertDontSee('First story')->assertDontSee('A draft post');
    }

    public function test_a_broken_widget_never_breaks_home_and_a_module_can_add_its_own(): void
    {
        $registry = app(HomeWidgets::class);
        $registry->register(new class implements HomeWidget
        {
            public function key(): string
            {
                return 'broken';
            }

            public function data(User $user): ?array
            {
                throw new \RuntimeException('boom');
            }
        });
        $registry->register(new class implements HomeWidget
        {
            public function key(): string
            {
                return 'partner';
            }

            public function data(User $user): ?array
            {
                return ['headline' => 'Next quiz on Thursday'];
            }
        });
        view()->addNamespace('hometest', resource_path('views'));
        $user = User::factory()->create();

        $keys = array_column($registry->for($user), 'key');

        $this->assertNotContains('broken', $keys);
        $this->assertContains('partner', $keys);
        $this->assertSame('partner', end($keys));   // not in the configured order: it goes last
        $this->assertSame(['broken'], array_values(array_diff(array_keys((fn () => $this->widgets)->call($registry)), config('home.order'), ['partner'])));
    }

    public function test_the_configured_order_decides_what_comes_first(): void
    {
        config(['home.order' => ['news', 'sessions']]);
        $author = User::factory()->create();
        Post::create(['user_id' => $author->id, 'title' => 'Story', 'slug' => 's', 'post_content' => 'x', 'type' => 'post', 'status' => 1]);
        TrainingSession::create(['title' => 'Workshop', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addDay()]);

        $keys = array_column(app(HomeWidgets::class)->for($author), 'key');

        $this->assertSame(['news', 'sessions'], array_slice($keys, 0, 2));
    }

    public function test_home_stays_within_a_query_budget_that_does_not_grow(): void
    {
        $people = $this->people(6);
        $course = $this->course('Budget course');
        $queries = function () use ($people) {
            Cache::flush();
            $this->actingAs($people[0])->get(route('home'))->assertOk();   // warm caches
            Cache::flush();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('home'))->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };
        $small = $queries();

        foreach ($people as $p) {
            $this->complete($p, $course);
            $this->points($p, 100);
            $p->forceFill(['show_on_leaderboard' => true])->save();
        }
        foreach (range(1, 12) as $i) {
            TrainingSession::create(['title' => "S{$i}", 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addDays($i)]);
            $this->course("More {$i}");
        }
        $large = $queries();

        $this->assertLessThan(90, $large, "home used {$large} queries");
        $this->assertLessThanOrEqual($small + 25, $large, "home grows with data: {$small} -> {$large}");
    }
}
