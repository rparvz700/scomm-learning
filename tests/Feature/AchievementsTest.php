<?php

namespace Tests\Feature;

use App\Events\LearningActivityCompleted;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\Achievements\AchievementService;
use App\Services\Achievements\Catalogue;
use App\Services\Achievements\Streak;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AchievementsTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AchievementService
    {
        return app(AchievementService::class);
    }

    private function completed(User $user, string $type = 'course', ?string $when = null, array $item = [], ?LearningAssignment $assignment = null): LearningRecord
    {
        $learningItem = LearningItem::create($item + ['type' => $type, 'module' => 'x', 'source_id' => random_int(1000, 999999), 'title' => ucfirst($type).' '.uniqid(), 'status' => 'published']);

        return LearningRecord::create(['user_id' => $user->id, 'learning_item_id' => $learningItem->id, 'status' => 'completed', 'progress' => 100, 'completed_at' => $when ?? now(), 'assignment_id' => $assignment?->id]);
    }

    public function test_levels_follow_the_points(): void
    {
        $this->assertSame('starter', Catalogue::level(0)['key']);
        $this->assertSame('explorer', Catalogue::level(100)['key']);
        $this->assertSame(50, Catalogue::level(200)['percent']);   // halfway from 100 to 300
        $this->assertSame('master', Catalogue::level(5000)['key']);
        $this->assertNull(Catalogue::level(5000)['next_key']);
        $this->assertSame(100, Catalogue::level(5000)['percent']);
    }

    public function test_the_streak_counts_weeks_forgives_one_gap_per_quarter_and_never_punishes_this_week(): void
    {
        $now = Carbon::parse('2027-05-12');   // a Wednesday; this week starts Monday 10 May
        $mon = fn (string $date) => Carbon::parse($date)->startOfWeek()->toDateString();

        $this->assertSame(0, Streak::compute([], $now)['current']);
        // active the last three weeks, this week not yet: still alive
        $this->assertSame(3, Streak::compute([$mon('2027-04-19'), $mon('2027-04-26'), $mon('2027-05-03')], $now)['current']);
        // one missing week is forgiven (once per quarter)
        $this->assertSame(3, Streak::compute([$mon('2027-04-12'), $mon('2027-04-26'), $mon('2027-05-03')], $now)['current']);
        // two missing weeks break it
        $broken = Streak::compute([$mon('2027-03-29'), $mon('2027-04-26'), $mon('2027-05-03')], $now);
        $this->assertSame(2, $broken['current']);
        $this->assertSame(2, $broken['longest']);
        // a second forgiven gap in the same quarter breaks it
        $twice = Streak::compute([$mon('2027-04-05'), $mon('2027-04-19'), $mon('2027-05-03')], $now);
        $this->assertSame(1, $twice['current']);
        // nothing for a month: not alive, but the longest run is remembered
        $old = Streak::compute([$mon('2027-02-01'), $mon('2027-02-08'), $mon('2027-02-15')], $now);
        $this->assertSame([0, 3], [$old['current'], $old['longest']]);
    }

    public function test_completing_things_earns_points_once_and_badges(): void
    {
        $user = User::factory()->create();
        $this->completed($user);
        $this->completed($user, 'path');

        $result = $this->service()->sync($user, false);
        $this->assertSame(100 + 200, $result['points']);
        $this->assertEqualsCanonicalizing(['first_step', 'finisher', 'path_walker'], $result['new_badges']);

        $again = $this->service()->sync($user, false);   // nothing is awarded twice
        $this->assertSame(300, $again['points']);
        $this->assertSame([], $again['new_badges']);
        $this->assertSame(3, UserBadge::where('user_id', $user->id)->count());
    }

    public function test_finishing_before_the_due_date_adds_a_bonus_and_the_on_time_badge(): void
    {
        $user = User::factory()->create();
        $item = LearningItem::create(['type' => 'course', 'module' => 'courses', 'source_id' => 5, 'title' => 'Fire safety', 'status' => 'published', 'mandatory' => true]);
        $assignment = LearningAssignment::create(['learning_item_id' => $item->id, 'target_type' => 'user', 'target_id' => (string) $user->id, 'due_at' => now()->addDays(5)]);
        LearningRecord::create(['user_id' => $user->id, 'learning_item_id' => $item->id, 'assignment_id' => $assignment->id, 'status' => 'completed', 'progress' => 100, 'completed_at' => now()]);

        $result = $this->service()->sync($user, false);

        $this->assertSame(120, $result['points']);
        $this->assertContains('on_time', $result['new_badges']);

        $late = User::factory()->create();
        $assignment2 = LearningAssignment::create(['learning_item_id' => $item->id, 'target_type' => 'user', 'target_id' => (string) $late->id, 'due_at' => now()->subDays(2)]);
        LearningRecord::create(['user_id' => $late->id, 'learning_item_id' => $item->id, 'assignment_id' => $assignment2->id, 'status' => 'completed', 'progress' => 100, 'completed_at' => now()]);
        $this->assertSame(100, $this->service()->sync($late, false)['points']);
    }

    public function test_sessions_surveys_and_quizzes_earn_points(): void
    {
        $user = User::factory()->create();
        $session = TrainingSession::create(['title' => 'S', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()]);
        $day = TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->toDateString()]);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);
        TrainingAttendance::create(['session_day_id' => $day->id, 'user_id' => $user->id, 'marked_at' => now()]);
        $session->syncRecord($user->id);   // attended every day: the session record completes
        TrainingSurveySubmission::create(['session_id' => $session->id, 'user_id' => $user->id, 'email' => $user->email, 'audience' => 'participant', 'status' => 'submitted', 'submitted_at' => now()]);
        Attempt::create(['user_id' => $user->id, 'quiz_id' => 7, 'course_id' => 1, 'status' => 'passed', 'passed' => 1, 'earned_percent' => 95]);
        Attempt::create(['user_id' => $user->id, 'quiz_id' => 7, 'course_id' => 1, 'status' => 'passed', 'passed' => 1, 'earned_percent' => 100]);   // the second pass earns nothing more

        $result = $this->service()->sync($user, false);

        // 30 (day) + 50 (session) + 20 (survey) + 30 (quiz, once)
        $this->assertSame(130, $result['points']);
        $this->assertContains('quiz_ace', $result['new_badges']);
        $this->assertEqualsCanonicalizing(['session_day', 'session', 'survey', 'quiz'], DB::table('learning_points')->where('user_id', $user->id)->pluck('source')->all());
    }

    public function test_volume_and_streak_badges_use_their_thresholds(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->completed($user, 'course', now()->subWeeks($i)->toDateTimeString());   // five different weeks in a row
        }

        $result = $this->service()->sync($user, false);

        $this->assertContains('finisher_5', $result['new_badges']);
        $this->assertContains('streak_4', $result['new_badges']);
        $this->assertNotContains('finisher_10', $result['new_badges']);
        $this->assertGreaterThanOrEqual(5, $result['streak']['longest']);
        $this->assertSame(5 * 100 + 4 * 10, $result['points']);   // the second to fifth week of the streak add 10 each
    }

    public function test_a_new_badge_notifies_an_established_learner_but_not_the_first_backfill(): void
    {
        $fresh = User::factory()->create();
        $this->completed($fresh);
        $this->service()->sync($fresh);   // first run for this person: no notices
        $this->assertSame(0, $fresh->notifications()->count());

        $this->completed($fresh, 'path');
        $this->service()->sync($fresh);   // an established learner earns something new
        $kinds = $fresh->notifications()->get()->pluck('data.kind')->all();
        $this->assertContains('badge_earned', $kinds);
    }

    public function test_the_overview_shows_level_counts_badges_and_next_steps(): void
    {
        $user = User::factory()->create(['name' => 'Rima Khan']);
        $course = Course::factory()->create(['status' => 1, 'title' => 'Excel basics', 'company' => 'all']);
        $item = LearningItem::forCourse($course);
        LearningRecord::create(['user_id' => $user->id, 'learning_item_id' => $item->id, 'status' => 'in_progress', 'progress' => 75]);
        $this->completed($user);

        $page = $this->actingAs($user)->get(route('enrolled_courses'))->assertOk();

        $page->assertSee('Hello, Rima')->assertSee('Level: Explorer')->assertSee('100 points')->assertSee('Finisher')->assertSee('Excel basics')->assertSee('Resume')->assertSee('New');
        $this->actingAs($user)->get(route('enrolled_courses'))->assertDontSee('motion-safe:animate-pulse');   // "New" shows once
    }

    public function test_today_shows_a_session_with_a_check_in_box(): void
    {
        $user = User::factory()->create();
        $session = TrainingSession::create(['title' => 'Negotiation today', 'mode' => 'offline', 'status' => 'published', 'location' => 'Room 4', 'starts_at' => now(), 'ends_at' => now()]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->toDateString(), 'starts_at' => '10:00:00']);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('enrolled_courses'))->assertSee('Negotiation today')->assertSee(route('sessions.check_in', $session->id), false)->assertSee('Room 4');
    }

    public function test_path_progress_and_the_certificates_tab_show_up(): void
    {
        $user = User::factory()->create();
        $path = LearningPath::create(['title' => 'New joiner path', 'company' => 'all', 'status' => 'published']);
        $item = $path->item();
        LearningRecord::create(['user_id' => $user->id, 'learning_item_id' => $item->id, 'status' => 'in_progress', 'progress' => 40]);

        $this->actingAs($user)->get(route('enrolled_courses'))->assertSee('New joiner path')->assertSee('My learning paths');
        $this->actingAs($user)->get(route('enrolled_courses', ['tab' => 'certificates']))->assertOk()->assertSee('Certificates');
    }

    public function test_opting_out_hides_points_and_badges_from_the_person_and_their_manager(): void
    {
        Access::seed();
        $manager = User::factory()->create();
        $manager->assignRole(Access::MANAGER);
        $person = User::factory()->create(['manager_id' => $manager->id, 'name' => 'Private Person']);
        $this->completed($person);
        $this->service()->sync($person, false);

        $this->actingAs($manager)->get(route('learning.team'))->assertOk()->assertSee('Private Person')->assertSee('Explorer')->assertSee('100 Points');

        $this->actingAs($person)->post(route('profile_settings'), ['name' => 'Private Person'])->assertRedirect();   // the box is not ticked
        $this->assertFalse($person->fresh()->show_achievements);
        $this->actingAs($person)->get(route('enrolled_courses'))->assertOk()->assertSee('switched off')->assertDontSee('Level: ');
        $this->actingAs($manager)->get(route('learning.team'))->assertOk()->assertDontSee('100 Points');
        $this->assertSame(0, $person->notifications()->count());

        $this->actingAs($person)->post(route('profile_settings'), ['name' => 'Private Person', 'show_achievements' => 1]);
        $this->assertTrue($person->fresh()->show_achievements);
    }

    public function test_the_backfill_command_has_a_dry_run_and_is_repeatable(): void
    {
        $user = User::factory()->create();
        $this->completed($user);

        $this->artisan('achievements:sync', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('learning_points')->count());
        $this->assertSame(0, UserBadge::count());

        $this->artisan('achievements:sync')->assertSuccessful();
        $this->artisan('achievements:sync')->assertSuccessful();
        $this->assertSame(100, DB::table('learning_points')->where('user_id', $user->id)->sum('points'));
        $this->assertSame(0, $user->notifications()->count());   // history is not announced
    }

    public function test_completing_a_course_through_the_event_awards_immediately(): void
    {
        $user = User::factory()->create();
        $record = $this->completed($user);

        LearningActivityCompleted::dispatch($record);

        $this->assertSame(100, DB::table('learning_points')->where('user_id', $user->id)->sum('points'));
        $this->assertTrue(UserBadge::where('user_id', $user->id)->where('badge_key', 'finisher')->exists());
    }

    public function test_the_header_has_no_sessions_link_and_staff_keep_the_session_list(): void
    {
        Access::seed();
        $learner = User::factory()->create();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);

        $html = $this->actingAs($learner)->get(route('home'))->getContent();
        $header = substr($html, 0, strpos($html, '</header>'));
        $this->assertStringNotContainsString('href="'.route('sessions.index').'"', $header);
        $this->actingAs($lnd)->get(route('sessions.index'))->assertOk();
        $this->actingAs($lnd)->get(route('sessions.show', TrainingSession::create(['title' => 'X', 'mode' => 'offline', 'status' => 'published'])->id))->assertOk();
    }

    public function test_course_levels_and_achievement_levels_do_not_share_a_language_group(): void
    {
        foreach (['en', 'bn'] as $locale) {
            app()->setLocale($locale);
            foreach ([0, 1, 2, 3] as $courseLevel) {
                $this->assertNotSame('ui.levels.'.$courseLevel, __('ui.levels.'.$courseLevel), "{$locale}: course level {$courseLevel} has a label");
            }
            foreach (array_keys(Catalogue::LEVELS) as $key) {
                $this->assertNotSame('ui.ach_levels.'.$key, __('ui.ach_levels.'.$key), "{$locale}: level {$key} has a label");
            }
        }
    }
}
