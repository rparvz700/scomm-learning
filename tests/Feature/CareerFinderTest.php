<?php

namespace Tests\Feature;

use App\Models\CareerGoal;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\SkillArea;
use App\Models\User;
use App\Services\CareerMatcher;
use App\Services\CourseTagSuggester;
use App\Services\Home\Widgets\CareerWidget;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CareerFinderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
        Cache::flush();
    }

    private function lnd(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    private function area(string $slug): SkillArea
    {
        return SkillArea::where('slug', $slug)->firstOrFail();
    }

    /** A published path with two courses and career tags. */
    private function path(string $title, array $tags = [], array $over = []): LearningPath
    {
        $path = LearningPath::create($over + ['title' => $title, 'company' => 'all', 'status' => 'published', 'level' => 'builder', 'prepares_for' => ['lead'], 'estimated_hours' => 12]);
        $path->skillAreas()->sync(collect($tags)->map(fn ($s) => $this->area($s)->id)->all());
        foreach ([1, 2] as $position) {
            $course = Course::factory()->create(['status' => 1, 'company' => 'all', 'title' => "$title $position"]);
            LearningPathCourse::create(['learning_path_id' => $path->id, 'learning_item_id' => LearningItem::forCourse($course)->id, 'position' => $position]);
        }

        return $path->fresh();
    }

    private function goal(User $user, array $over = []): CareerGoal
    {
        return CareerGoal::create($over + ['user_id' => $user->id, 'status' => 'draft', 'role_family' => 'operations', 'experience' => '1to3', 'direction' => 'lead', 'skill_area_ids' => [$this->area('leadership')->id, $this->area('communication')->id], 'weekly_hours' => '3', 'goal_type' => 'roles']);
    }

    public function test_the_starter_skill_areas_are_there(): void
    {
        $this->assertSame(11, SkillArea::count());   // ten starters and "Personal effectiveness"
        $this->assertSame('Leadership and management', $this->area('leadership')->name('en'));
        $this->assertSame('নেতৃত্ব ও ব্যবস্থাপনা', $this->area('leadership')->name('bn'));
    }

    public function test_the_best_fitting_paths_come_first_with_true_reasons(): void
    {
        $person = User::factory()->create();
        $strong = $this->path('Leading your first team', ['leadership', 'communication'], ['role_families' => ['operations']]);
        $partial = $this->path('Better communication', ['communication'], ['prepares_for' => ['specialist'], 'level' => 'advanced']);
        $unrelated = $this->path('Excel pro', ['data']);
        $goal = $this->goal($person);

        $result = app(CareerMatcher::class)->suggest($goal, $person);
        $titles = array_map(fn ($p) => $p['path']->title, $result['paths']);

        $this->assertSame('Leading your first team', $titles[0]);
        $this->assertNotContains('Excel pro', $titles);   // nothing in common: below the minimum
        $first = $result['paths'][0];
        $this->assertSame('strong', $first['label']);
        $this->assertSame(['covers', 'prepares', 'level', 'family', 'time'], array_column($first['reasons'], 'key'));
        $this->assertStringContainsString('Leadership and management', $first['reasons'][0]['params']['areas']);
        $this->assertSame(4, $first['weeks']);   // 12 hours at 3 hours a week
        $this->assertNotNull($partial);
        $this->assertNotNull($unrelated);
    }

    public function test_finished_mandatory_drafted_and_other_company_paths_are_never_suggested(): void
    {
        $person = User::factory()->create(['company_name' => 'scomm']);
        $done = $this->path('Already done', ['leadership']);
        $mandatory = $this->path('Compliance', ['leadership']);
        $draft = $this->path('Draft path', ['leadership'], ['status' => 'draft']);
        $other = $this->path('Other company', ['leadership'], ['company' => 'other-co']);
        $started = $this->path('Started path', ['leadership']);
        LearningItem::where('type', 'path')->where('source_id', $mandatory->id)->update(['mandatory' => true]);
        LearningRecord::create(['user_id' => $person->id, 'learning_item_id' => $done->item()->id, 'status' => 'completed', 'progress' => 100]);
        LearningRecord::create(['user_id' => $person->id, 'learning_item_id' => $started->item()->id, 'status' => 'in_progress', 'progress' => 30]);

        $paths = app(CareerMatcher::class)->suggest($this->goal($person), $person)['paths'];

        $this->assertSame(['Started path'], array_map(fn ($p) => $p['path']->title, $paths));
        $this->assertNotNull($paths[0]['record']);   // shown as "continue"
        $this->assertNotNull($draft);
        $this->assertNotNull($other);
    }

    public function test_the_journey_saves_each_answer_and_requires_direction_and_areas(): void
    {
        $person = User::factory()->create();
        $leadership = $this->area('leadership')->id;

        $this->actingAs($person)->get(route('career.index'))->assertOk()->assertSee('Plan my career')->assertSee('Start');
        $this->actingAs($person)->get(route('career.step', 1))->assertOk()->assertSee('Question 1 of 6');
        $this->actingAs($person)->post(route('career.step.save', 1), ['action' => 'skip'])->assertRedirect(route('career.step', 2));   // skippable
        $this->actingAs($person)->post(route('career.step.save', 2), ['experience' => '1to3'])->assertRedirect(route('career.step', 3));
        $this->actingAs($person)->post(route('career.step.save', 3), ['action' => 'skip'])->assertSessionHasErrors('direction');   // required: it cannot be skipped
        $this->assertSame('1to3', CareerGoal::where('user_id', $person->id)->value('experience'));
        $this->assertNull(CareerGoal::where('user_id', $person->id)->value('role_family'));
        $this->assertNotNull($leadership);
        $this->actingAs($person)->get(route('career.result'))->assertRedirect(route('career.step', 3));   // not enough answers yet
    }

    public function test_the_questions_can_be_answered_in_full_and_give_suggestions(): void
    {
        $person = User::factory()->create();
        $this->path('Leading your first team', ['leadership', 'communication']);
        $leadership = $this->area('leadership')->id;

        $this->actingAs($person)->post(route('career.step.save', 3), ['direction' => ''])->assertSessionHasErrors('direction');
        $this->actingAs($person)->post(route('career.step.save', 3), ['direction' => 'lead'])->assertRedirect(route('career.step', 4));
        $this->actingAs($person)->post(route('career.step.save', 4), ['skill_area_ids' => []])->assertSessionHasErrors('skill_area_ids');
        $this->actingAs($person)->post(route('career.step.save', 4), ['skill_area_ids' => [1, 2, 3, 4]])->assertSessionHasErrors('skill_area_ids');   // up to three
        $this->actingAs($person)->post(route('career.step.save', 4), ['skill_area_ids' => [$leadership]])->assertRedirect(route('career.step', 5));
        $this->actingAs($person)->post(route('career.step.save', 5), ['weekly_hours' => '3'])->assertRedirect(route('career.step', 6));
        $this->actingAs($person)->post(route('career.step.save', 6), ['goal_type' => 'roles'])->assertRedirect(route('career.result'));

        $draft = CareerGoal::where('user_id', $person->id)->firstOrFail();
        $this->assertSame(['lead', [$leadership], '3'], [$draft->direction, $draft->skill_area_ids, $draft->weekly_hours]);
        $this->actingAs($person)->get(route('career.result'))->assertOk()->assertSee('Leading your first team')->assertSee('Best match')->assertSee('Why this fits you')->assertSee('Join this path');
    }

    public function test_choosing_a_path_saves_the_goal_and_joins_the_path(): void
    {
        $person = User::factory()->create();
        $path = $this->path('Leading your first team', ['leadership']);
        $this->goal($person, ['skill_area_ids' => [$this->area('leadership')->id]]);

        $this->actingAs($person)->post(route('career.choose', $path->id))->assertRedirect(route('paths.show', $path->id));

        $goal = CareerGoal::where('user_id', $person->id)->firstOrFail();
        $this->assertSame('active', $goal->status);
        $this->assertSame($path->id, $goal->chosen_path_id);
        $this->assertTrue(LearningRecord::where('user_id', $person->id)->where('learning_item_id', $path->item()->id)->exists());   // the normal path join ran
        $this->actingAs($person)->get(route('career.goal'))->assertOk()->assertSee('Leading your first team')->assertSee('My career goal');
        $this->actingAs($person)->get(route('enrolled_courses'))->assertOk()->assertSee('My career')->assertSee('Leading your first team');
        $this->assertNull(app(CareerWidget::class)->data($person));   // Home stops inviting once there is a goal
    }

    public function test_when_nothing_fits_courses_are_offered_and_the_need_is_recorded_once(): void
    {
        $person = User::factory()->create();
        $this->path('Excel pro', ['data']);   // covers a different area
        $this->goal($person, ['skill_area_ids' => [$this->area('sales')->id], 'direction' => 'move']);

        $this->actingAs($person)->get(route('career.result'))->assertOk()->assertSee('We do not have a path for that yet');
        $this->actingAs($person)->get(route('career.result'))->assertOk();
        $this->assertSame(1, DB::table('career_demand')->where('user_id', $person->id)->count());
        $this->assertSame('move', DB::table('career_demand')->value('direction'));
    }

    public function test_topic_seekers_get_courses_next_to_paths(): void
    {
        $person = User::factory()->create();
        $this->path('Leading your first team', ['leadership']);
        $this->goal($person, ['skill_area_ids' => [$this->area('leadership')->id], 'goal_type' => 'topics']);

        $this->actingAs($person)->get(route('career.result'))->assertSee('Short courses on your topics')->assertSee('Leading your first team 1');
    }

    public function test_the_goal_is_private_until_shared_and_can_be_cleared(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole(Access::MANAGER);
        $manager = $manager->fresh();
        $person = User::factory()->create(['manager_id' => $manager->id]);
        $path = $this->path('Leading your first team', ['leadership']);
        $this->goal($person, ['status' => 'active', 'chosen_path_id' => $path->id]);

        $this->actingAs($manager)->get(route('learning.team'))->assertDontSee('Career goal (shared)');
        $this->actingAs($person)->post(route('career.share'), ['share' => 1])->assertSessionHas('success');
        $this->actingAs($manager)->get(route('learning.team'))->assertOk()->assertSee('Career goal (shared)')->assertSee('Lead a team')->assertSee('Leading your first team');
        $this->actingAs($person)->post(route('career.share'), [])->assertSessionHas('success');
        $this->actingAs($manager)->get(route('learning.team'))->assertDontSee('Career goal (shared)');

        DB::table('career_demand')->insert(['user_id' => $person->id, 'created_at' => now()]);
        $this->actingAs($person)->delete(route('career.clear'))->assertRedirect(route('career.index'));
        $this->assertSame(0, CareerGoal::where('user_id', $person->id)->count());
        $this->assertSame(0, DB::table('career_demand')->where('user_id', $person->id)->count());
    }

    public function test_a_retake_starts_from_the_saved_answers_and_archives_the_old_goal(): void
    {
        $person = User::factory()->create();
        $old = $this->goal($person, ['status' => 'active']);

        $this->actingAs($person)->get(route('career.step', 3))->assertOk();
        $draft = CareerGoal::where('user_id', $person->id)->where('status', 'draft')->firstOrFail();
        $this->assertSame('lead', $draft->direction);   // copied from the current goal

        $this->actingAs($person)->post(route('career.save'))->assertRedirect(route('career.goal'));
        $this->assertSame('dropped', $old->fresh()->status);
        $this->assertSame($draft->id, CareerGoal::activeFor($person)->id);
    }

    public function test_l_and_d_manage_skill_areas_and_tag_paths(): void
    {
        $lnd = $this->lnd();
        $path = $this->path('Leading your first team', []);

        $this->actingAs($lnd)->post(route('learning.skills.store'), ['name_en' => 'Negotiation', 'name_bn' => 'দরকষাকষি'])->assertSessionHas('success');
        $new = SkillArea::where('slug', 'negotiation')->firstOrFail();
        $this->actingAs($lnd)->post(route('learning.skills.update', $new->id), ['name_en' => 'Negotiation skills'])->assertSessionHas('success');
        $this->actingAs($lnd)->post(route('learning.skills.toggle', $new->id));
        $this->assertFalse($new->fresh()->active);
        $this->actingAs($lnd)->get(route('learning.skills'))->assertOk()->assertSee('Negotiation skills')->assertSee('Not tagged');

        $this->actingAs($lnd)->post(route('learning.paths.update', $path->id), [
            'title' => 'Leading your first team', 'company' => 'all', 'status' => 'published', 'career_tags' => 1, 'level' => 'starter', 'prepares_for' => ['lead', 'grow'],
            'role_families' => ['operations'], 'estimated_hours' => 20, 'skill_areas' => [$this->area('leadership')->id],
        ])->assertSessionHasNoErrors();
        $fresh = $path->fresh();
        $this->assertSame(['lead', 'grow'], $fresh->prepares_for);
        $this->assertSame('starter', $fresh->level);
        $this->assertSame([$this->area('leadership')->id], $fresh->skillAreas()->pluck('skill_areas.id')->all());
        $this->actingAs($lnd)->get(route('learning.paths.edit', $path->id))->assertOk()->assertSee('Career tags');

        // saving the path without the tag boxes leaves the tags alone
        $this->actingAs($lnd)->post(route('learning.paths.update', $path->id), ['title' => 'Renamed', 'company' => 'all', 'status' => 'published'])->assertSessionHasNoErrors();
        $this->assertCount(1, $path->fresh()->skillAreas);

        $this->actingAs(User::factory()->create())->get(route('learning.skills'))->assertForbidden();
    }

    public function test_the_report_shows_totals_but_hides_small_groups_and_lists_gaps(): void
    {
        $lnd = $this->lnd();
        $this->path('Excel pro', ['data']);   // only data is covered
        foreach (range(1, 5) as $i) {
            $this->goal(User::factory()->create(), ['status' => 'active', 'direction' => 'lead', 'skill_area_ids' => [$this->area('sales')->id]]);
        }
        $this->goal(User::factory()->create(), ['status' => 'active', 'direction' => 'grow', 'skill_area_ids' => [$this->area('data')->id]]);
        DB::table('career_demand')->insert(['user_id' => null, 'direction' => 'move', 'skill_area_ids' => json_encode([$this->area('sales')->id]), 'created_at' => now()]);

        $this->actingAs($lnd)->get(route('learning.career_report'))->assertOk()->assertSee('Career goals')->assertSee('Lead a team')
            ->assertSeeInOrder(['Grow in my current role', '< 5'], false)   // one person: never a number
            ->assertSee('No path covers this');
        $this->actingAs(User::factory()->create())->get(route('learning.career_report'))->assertForbidden();
    }

    public function test_home_invites_people_without_a_goal(): void
    {
        $person = User::factory()->create();

        $this->actingAs($person)->get(route('home'))->assertOk()->assertSee('Find your path');
    }

    public function test_courses_are_suggested_from_their_own_tags_even_when_in_no_path(): void
    {
        $person = User::factory()->create();
        $tagged = Course::factory()->create(['status' => 1, 'company' => 'all', 'title' => 'Selling with confidence']);
        $other = Course::factory()->create(['status' => 1, 'company' => 'all', 'title' => 'Plant care']);
        $tagged->skillAreas()->sync([$this->area('sales')->id]);
        $this->goal($person, ['skill_area_ids' => [$this->area('sales')->id], 'direction' => 'move']);

        $result = app(CareerMatcher::class)->suggest(CareerGoal::first(), $person);

        $this->assertSame([], $result['paths']);
        $this->assertSame(['Selling with confidence'], $result['courses']->pluck('title')->all());
        $this->assertNotNull($other);
        $this->actingAs($person)->get(route('career.result'))->assertSee('Courses that may help')->assertSee('Selling with confidence')->assertDontSee('Plant care');
    }

    public function test_tags_are_suggested_from_title_description_and_category_without_naming_the_company(): void
    {
        $suggester = app(CourseTagSuggester::class);
        $make = fn (string $title, ?string $desc = null) => Course::factory()->create(['status' => 1, 'title' => $title, 'short_description' => $desc]);

        $this->assertSame(['compliance'], $suggester->suggest($make('Summit Communications Ltd. Code of Conduct (CoC)')));   // the company name is not a topic
        $this->assertContains('communication', $suggester->suggest($make('HOW TO TALK TO ANYONE')));
        $this->assertContains('leadership', $suggester->suggest($make('Situational Leadership Essentials')));
        $this->assertSame(['personal'], $suggester->suggest($make('"Mind Management, Not Time Management"')));   // management in a mind-management title is not leadership
        $this->assertContains('digital', $suggester->suggest($make('Artificial Intelligence Capabilities for Professionals')));
        $this->assertSame([], $suggester->suggest($make('Monthly Knowledge Byte')));   // no keyword: no tag rather than a wrong one
    }

    public function test_the_command_previews_first_and_only_tags_untagged_courses_when_applied(): void
    {
        $leader = Course::factory()->create(['status' => 1, 'title' => 'Situational Leadership Essentials']);
        $kept = Course::factory()->create(['status' => 1, 'title' => 'Leadership already tagged']);
        $kept->skillAreas()->sync([$this->area('sales')->id]);
        Course::factory()->create(['status' => 1, 'title' => 'Monthly Knowledge Byte']);

        $this->artisan('career:tag-courses')->expectsOutputToContain('Would tag 1 course')->assertSuccessful();
        $this->assertCount(0, $leader->fresh()->skillAreas);   // a preview writes nothing

        $this->artisan('career:tag-courses', ['--apply' => true])->expectsOutputToContain('Tagged 1 course')->assertSuccessful();
        $this->assertSame(['leadership'], $leader->fresh()->skillAreas->pluck('slug')->all());
        $this->assertSame(['sales'], $kept->fresh()->skillAreas->pluck('slug')->all());   // untouched
    }

    public function test_l_and_d_tag_courses_by_hand_or_accept_the_suggestions(): void
    {
        $lnd = $this->lnd();
        $one = Course::factory()->create(['status' => 1, 'title' => 'Situational Leadership Essentials']);
        $two = Course::factory()->create(['status' => 1, 'title' => 'Plant care']);

        $this->actingAs($lnd)->get(route('learning.skills.courses'))->assertOk()->assertSee('Tag courses')->assertSee('Situational Leadership Essentials')->assertSee('2 courses have no tags yet');
        $this->actingAs($lnd)->post(route('learning.skills.courses.save', $two->id), ['skill_areas' => [$this->area('technical')->id]])->assertSessionHas('success');
        $this->assertSame(['technical'], $two->fresh()->skillAreas->pluck('slug')->all());

        $this->actingAs($lnd)->post(route('learning.skills.courses.suggest'))->assertSessionHas('success');
        $this->assertSame(['leadership'], $one->fresh()->skillAreas->pluck('slug')->all());
        $this->actingAs($lnd)->get(route('learning.skills.courses', ['q' => 'plant']))->assertSee('Plant care')->assertDontSee('Situational Leadership');
        $this->actingAs(User::factory()->create())->get(route('learning.skills.courses'))->assertForbidden();
    }
}
