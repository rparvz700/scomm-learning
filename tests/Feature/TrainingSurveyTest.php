<?php

namespace Tests\Feature;

use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveyAnswer;
use App\Models\Training\TrainingSurveyQuestion;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Services\Training\SurveyException;
use App\Services\Training\SurveyService;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingSurveyTest extends TestCase
{
    use RefreshDatabase;

    private TrainingKpi $content;

    private TrainingKpi $trainer;

    private array $q = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->content = TrainingKpi::create(['name' => 'Content', 'weight' => 5]);
        $this->trainer = TrainingKpi::create(['name' => 'Trainer', 'weight' => 2]);
        $this->q['c1'] = TrainingSurveyQuestion::create(['kpi_id' => $this->content->id, 'focus' => 'Competence', 'audience' => 'participant', 'question' => 'Useful?']);
        $this->q['c2'] = TrainingSurveyQuestion::create(['kpi_id' => $this->content->id, 'focus' => 'Competence', 'audience' => 'participant', 'question' => 'Clear?']);
        $this->q['t1'] = TrainingSurveyQuestion::create(['kpi_id' => $this->trainer->id, 'focus' => null, 'audience' => 'participant', 'question' => 'Good trainer?']);
        $this->q['other'] = TrainingSurveyQuestion::create(['kpi_id' => $this->content->id, 'focus' => 'Culture', 'audience' => 'participant', 'question' => 'Culture only?']);
        $this->q['m1'] = TrainingSurveyQuestion::create(['kpi_id' => $this->content->id, 'focus' => 'Competence', 'audience' => 'manager', 'question' => 'Did it help the team?']);
    }

    private function makeSession(array $attributes = []): TrainingSession
    {
        return TrainingSession::create($attributes + [
            'title' => 'Excel', 'mode' => 'offline', 'status' => 'published', 'focus' => 'Competence', 'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3),
            'survey_start' => now()->subDay()->toDateString(), 'survey_expiry' => now()->addDays(7)->toDateString(),
            'manager_survey_start' => now()->subDay()->toDateString(), 'manager_survey_expiry' => now()->addDays(7)->toDateString(),
        ]);
    }

    private function enrol(TrainingSession $session, ?User $manager = null): User
    {
        $user = User::factory()->create(['manager_id' => $manager?->id]);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);

        return $user;
    }

    public function test_the_index_is_the_mean_of_the_kpi_means(): void
    {
        $service = app(SurveyService::class);
        $questions = $service->questions($this->makeSession(), 'participant');

        // Content 4 and 2 -> 3.0, Trainer 5 -> 5.0, index (3 + 5) / 2 = 4.0
        [$kpis, $index] = $service->score($questions, [$this->q['c1']->id => 4, $this->q['c2']->id => 2, $this->q['t1']->id => 5]);

        $this->assertSame([$this->content->id => 3.0, $this->trainer->id => 5.0], $kpis);
        $this->assertSame(4.0, $index);
    }

    public function test_questions_match_the_session_focus_and_general_ones_apply_everywhere(): void
    {
        $titles = app(SurveyService::class)->questions($this->makeSession(), 'participant')->pluck('question')->all();

        $this->assertEqualsCanonicalizing(['Useful?', 'Clear?', 'Good trainer?'], $titles);
    }

    public function test_a_participant_submits_once_and_cannot_change_it(): void
    {
        $session = $this->makeSession();
        $user = $this->enrol($session);
        $answers = [$this->q['c1']->id => 5, $this->q['c2']->id => 4, $this->q['t1']->id => 3];

        $this->actingAs($user)->get(route('sessions.survey', $session->id))->assertOk()->assertSee('Useful?')->assertDontSee('Culture only?');
        $this->actingAs($user)->post(route('sessions.survey.submit', $session->id), ['answers' => $answers, 'open_text' => 'Great'])->assertRedirect(route('enrolled_courses', ['tab' => 'surveys']));

        $row = TrainingSurveySubmission::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('submitted', $row->status);
        $this->assertSame(3.75, $row->average_index);   // (4.5 + 3) / 2
        $this->assertSame('Great', $row->open_text);
        $this->assertSame(3, TrainingSurveyAnswer::where('submission_id', $row->id)->count());

        $this->actingAs($user)->post(route('sessions.survey.submit', $session->id), ['answers' => array_map(fn () => 1, $answers)])->assertSessionHasErrors('survey');
        $this->assertSame(3.75, $row->fresh()->average_index);
        $this->actingAs($user)->get(route('sessions.survey', $session->id))->assertOk()->assertSee('Great');
    }

    public function test_answers_must_be_complete_and_between_one_and_five(): void
    {
        $session = $this->makeSession();
        $user = $this->enrol($session);
        $service = app(SurveyService::class);

        foreach ([[$this->q['c1']->id => 5, $this->q['c2']->id => 4], [$this->q['c1']->id => 6, $this->q['c2']->id => 4, $this->q['t1']->id => 3], [$this->q['c1']->id => 'x', $this->q['c2']->id => 4, $this->q['t1']->id => 3]] as $bad) {
            try {
                $service->submit($session, $user, 'participant', $bad, null);
                $this->fail('should be refused');
            } catch (SurveyException $e) {
                $this->assertSame('incomplete', $e->reason);
            }
        }
        $this->assertSame(0, TrainingSurveyAnswer::count());
    }

    public function test_the_window_and_enrolment_are_enforced(): void
    {
        $service = app(SurveyService::class);
        $later = $this->makeSession(['survey_start' => now()->addDay()->toDateString(), 'survey_expiry' => now()->addDays(5)->toDateString()]);
        $over = $this->makeSession(['survey_start' => now()->subDays(9)->toDateString(), 'survey_expiry' => now()->subDay()->toDateString()]);
        $none = $this->makeSession(['survey_start' => null, 'survey_expiry' => null]);
        $open = $this->makeSession();
        $user = User::factory()->create();
        foreach ([$later, $over, $none, $open] as $s) {
            TrainingParticipant::create(['session_id' => $s->id, 'user_id' => $user->id]);
        }
        $all = [$this->q['c1']->id => 5, $this->q['c2']->id => 5, $this->q['t1']->id => 5];

        $reason = function (TrainingSession $s) use ($service, $user, $all) {
            try {
                $service->submit($s, $user, 'participant', $all, null);
            } catch (SurveyException $e) {
                return $e->reason;
            }

            return 'ok';
        };

        $this->assertSame('upcoming', $reason($later));
        $this->assertSame('closed', $reason($over));
        $this->assertSame('closed', $reason($none));
        $this->assertSame('ok', $reason($open));
        $this->assertSame('not_allowed', $this->tryAs($service, User::factory()->create(), $this->makeSession(), $all));
    }

    private function tryAs(SurveyService $service, User $user, TrainingSession $s, array $answers): string
    {
        try {
            $service->submit($s, $user, 'participant', $answers, null);
        } catch (SurveyException $e) {
            return $e->reason;
        }

        return 'ok';
    }

    public function test_did_not_attend_is_recorded_without_a_score(): void
    {
        $session = $this->makeSession();
        $user = $this->enrol($session);

        $this->actingAs($user)->post(route('sessions.survey.submit', $session->id), ['not_attended' => 1])->assertRedirect(route('enrolled_courses', ['tab' => 'surveys']));

        $row = TrainingSurveySubmission::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('not_attended', $row->status);
        $this->assertNull($row->average_index);
        $this->actingAs($user)->get(route('sessions.survey', $session->id))->assertSee('did not attend');
    }

    public function test_a_manager_rates_the_session_once_for_the_team(): void
    {
        $session = $this->makeSession();
        $boss = User::factory()->create();
        $a = $this->enrol($session, $boss);
        $b = $this->enrol($session, $boss);
        $stranger = $this->enrol($session);   // not in the boss's team

        $this->actingAs($boss)->get(route('sessions.team_survey', $session->id))->assertOk()->assertSee($a->name)->assertSee($b->name)->assertSee('Did it help the team?')->assertDontSee($stranger->name);
        $this->actingAs($boss)->post(route('sessions.team_survey.submit', $session->id), ['answers' => [$this->q['m1']->id => 4], 'open_text' => 'Visible change'])->assertRedirect(route('enrolled_courses', ['tab' => 'surveys']));

        $row = TrainingSurveySubmission::where('audience', 'manager')->firstOrFail();
        $this->assertSame($boss->id, $row->user_id);
        $this->assertSame(4.0, $row->average_index);
        $this->actingAs($boss)->post(route('sessions.team_survey.submit', $session->id), ['answers' => [$this->q['m1']->id => 1]])->assertSessionHasErrors('survey');

        $this->actingAs($stranger)->get(route('sessions.team_survey', $session->id))->assertNotFound();
        $this->actingAs($boss)->get(route('enrolled_courses', ['tab' => 'surveys']))->assertOk()->assertSee('Excel');
    }

    public function test_a_manager_sees_who_in_the_team_answered_and_their_answers(): void
    {
        $session = $this->makeSession();
        $boss = User::factory()->create();
        $a = $this->enrol($session, $boss);
        $b = $this->enrol($session, $boss);
        $stranger = $this->enrol($session);
        app(SurveyService::class)->submit($session, $a, 'participant', [$this->q['c1']->id => 5, $this->q['c2']->id => 3, $this->q['t1']->id => 4], 'Private comment');
        app(SurveyService::class)->submit($session, $stranger, 'participant', [$this->q['c1']->id => 1, $this->q['c2']->id => 1, $this->q['t1']->id => 1], null);

        $page = $this->actingAs($boss)->get(route('sessions.team_survey', $session->id))->assertOk();
        $page->assertSee('1 of 2 answered')->assertSee('Submitted')->assertSee('Not submitted')->assertSee('Useful?')->assertSee('5/5')
            ->assertDontSee('Private comment')->assertDontSee($stranger->name);
        $rows = $page->viewData('teamRows')->keyBy(fn ($r) => $r['user']->id);
        $this->assertSame('done', $rows[$a->id]['state']);
        $this->assertSame('pending', $rows[$b->id]['state']);
    }

    public function test_my_surveys_lists_open_and_done_surveys_and_hides_old_closed_ones(): void
    {
        $open = $this->makeSession(['title' => 'Open one']);
        $old = $this->makeSession(['title' => 'Old closed one', 'survey_start' => now()->subDays(20)->toDateString(), 'survey_expiry' => now()->subDays(10)->toDateString()]);
        $user = $this->enrol($open);
        TrainingParticipant::create(['session_id' => $old->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('enrolled_courses', ['tab' => 'surveys']))->assertOk()->assertSee('Surveys (1)');   // the tab counts the open ones
        $titles = app(SurveyService::class)->listsFor($user)['participant']->pluck('session.title')->all();
        $this->assertSame(['Open one'], $titles);   // an old, never answered survey is left out
        $this->actingAs($user)->get(route('sessions.show', $open->id))->assertSee('Give feedback');
    }

    public function test_the_surveys_table_searches_filters_and_pages_on_the_server(): void
    {
        $user = User::factory()->create();
        $open = $this->makeSession(['title' => 'Pending alpha']);
        TrainingParticipant::create(['session_id' => $open->id, 'user_id' => $user->id]);
        // twelve answered surveys on older sessions that never had a survey window
        foreach (range(1, 12) as $i) {
            $s = $this->makeSession(['title' => 'Answered '.$i, 'starts_at' => now()->subDays(40 + $i), 'survey_expiry' => null, 'manager_survey_expiry' => null]);
            TrainingSurveySubmission::create(['session_id' => $s->id, 'user_id' => $user->id, 'email' => mb_strtolower($user->email), 'audience' => 'participant', 'status' => 'submitted', 'submitted_at' => now()]);
        }
        $get = fn (array $q = []) => $this->actingAs($user)->get(route('enrolled_courses', ['tab' => 'surveys'] + $q));

        $titles = fn (array $q = []) => $get($q)->assertOk()->viewData('surveyTable')->pluck('session.title')->all();

        $first = $titles();
        $this->assertCount(10, $first);   // 10 a page, newest first
        $this->assertSame('Pending alpha', $first[0]);
        $this->assertSame(['Answered 10', 'Answered 11', 'Answered 12'], $titles(['sp' => 2]));   // the rest are on page 2
        $this->assertSame(['Pending alpha'], $titles(['status' => 'pending']));
        $this->assertNotContains('Pending alpha', $titles(['status' => 'done']));
        $this->assertSame(['Answered 7'], $titles(['sq' => 'answered 7']));
        $this->assertSame([], $titles(['sq' => 'nothing like this']));
        $get(['sq' => 'nothing like this'])->assertSee(__('ui.table.empty_search'));
    }

    public function test_l_and_d_sees_results_and_learners_do_not(): void
    {
        Access::seed();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $session = $this->makeSession();
        $user = $this->enrol($session);
        $this->enrol($session);
        app(SurveyService::class)->submit($session, $user, 'participant', [$this->q['c1']->id => 5, $this->q['c2']->id => 5, $this->q['t1']->id => 4], 'Loved it');

        $this->actingAs($lnd)->get(route('sessions.results', $session->id))->assertOk()->assertSee('Loved it')->assertSee('4.50')->assertSee('Content');
        $this->actingAs($user)->get(route('sessions.results', $session->id))->assertForbidden();
    }

    public function test_the_question_bank_is_managed_by_l_and_d_only(): void
    {
        Access::seed();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('sessions.questions'))->assertForbidden();
        $this->actingAs($lnd)->get(route('sessions.questions'))->assertOk()->assertSee('Useful?');

        $this->actingAs($lnd)->post(route('sessions.kpis.store'), ['name' => 'Impact', 'weight' => 3])->assertRedirect();
        $kpi = TrainingKpi::where('name', 'Impact')->firstOrFail();
        $this->actingAs($lnd)->post(route('sessions.questions.store'), ['question' => 'Will you apply it?', 'kpi_id' => $kpi->id, 'audience' => 'participant', 'focus' => ''])->assertRedirect();
        $question = TrainingSurveyQuestion::where('question', 'Will you apply it?')->firstOrFail();
        $this->assertNull($question->focus);

        $this->actingAs($lnd)->delete(route('sessions.kpis.destroy', $kpi->id))->assertSessionHas('error');   // still has a question
        $this->assertNotNull($kpi->fresh());

        $session = $this->makeSession();
        $user = $this->enrol($session);
        TrainingSurveyAnswer::create(['submission_id' => 1, 'question_id' => $this->q['c1']->id, 'answer' => '5']);
        $this->actingAs($lnd)->delete(route('sessions.questions.destroy', $this->q['c1']->id))->assertSessionHas('error');
        $this->actingAs($lnd)->delete(route('sessions.questions.destroy', $question->id))->assertSessionHas('success');
        $this->actingAs($lnd)->delete(route('sessions.kpis.destroy', $kpi->id))->assertSessionHas('success');
        $this->assertNull($kpi->fresh());
        $this->assertNotNull($user);
    }

    public function test_survey_notices_go_out_once_to_attendees_and_managers(): void
    {
        $session = $this->makeSession();
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->subDays(3)->toDateString()]);
        $day = $session->days()->first();
        $boss = User::factory()->create();
        $attended = $this->enrol($session, $boss);
        $absent = $this->enrol($session, $boss);
        TrainingAttendance::create(['session_day_id' => $day->id, 'user_id' => $attended->id, 'marked_at' => now()]);

        $this->artisan('training:survey-notify')->assertSuccessful();
        $this->artisan('training:survey-notify')->assertSuccessful();

        $this->assertSame(1, $attended->notifications()->count());
        $this->assertSame('survey_open', $attended->notifications()->first()->data['kind']);
        $this->assertSame(0, $absent->notifications()->count());
        $this->assertSame(1, $boss->notifications()->count());
        $this->assertSame('team_survey_open', $boss->notifications()->first()->data['kind']);
    }
}
