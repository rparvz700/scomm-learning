<?php

namespace Tests\Feature;

use App\Mail\TrainingCalendarMail;
use App\Models\Department;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingMailBatch;
use App\Models\Training\TrainingMailExclusion;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveyQuestion;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Services\ComplianceReport;
use App\Services\Training\ManagerMailer;
use App\Services\Training\SurveyService;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrainingReportsTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user;
    }

    private function makeSession(string $title, string $date, array $attributes = []): TrainingSession
    {
        $session = TrainingSession::create($attributes + [
            'title' => $title, 'mode' => 'offline', 'status' => 'published', 'focus' => 'Competence', 'starts_at' => $date.' 09:00', 'ends_at' => $date.' 12:00',
            'survey_start' => $date, 'survey_expiry' => date('Y-m-d', strtotime($date.' +10 years')), 'manager_survey_start' => $date, 'manager_survey_expiry' => date('Y-m-d', strtotime($date.' +10 years')),
        ]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => $date, 'starts_at' => '09:00:00', 'ends_at' => '12:00:00']);

        return $session->fresh();
    }

    private function enrol(TrainingSession $session, array $user = [], string $company = 'scomm'): User
    {
        $person = User::factory()->create($user);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $person->id, 'company' => $company]);
        $session->syncRecord($person->id);

        return $person;
    }

    private function attend(TrainingSession $session, User $user): void
    {
        TrainingAttendance::create(['session_day_id' => $session->days()->first()->id, 'user_id' => $user->id, 'marked_at' => now()]);
        $session->syncRecord($user->id);
    }

    private function surveyed(): array
    {
        $kpi = TrainingKpi::create(['name' => 'Content', 'weight' => 1]);
        $p = TrainingSurveyQuestion::create(['kpi_id' => $kpi->id, 'focus' => 'Competence', 'audience' => 'participant', 'question' => 'Useful?']);
        $m = TrainingSurveyQuestion::create(['kpi_id' => $kpi->id, 'focus' => 'Competence', 'audience' => 'manager', 'question' => 'Helped?']);

        return [$p, $m];
    }

    public function test_reports_are_for_l_and_d_only(): void
    {
        $lnd = $this->lnd();
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('sessions.reports'))->assertForbidden();
        $this->actingAs($lnd)->get(route('sessions.reports'))->assertOk()->assertSee('Overview');
        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'nonsense']))->assertNotFound();
        foreach (['completion', 'survey', 'training', 'impact', 'department'] as $type) {
            $this->actingAs($lnd)->get(route('sessions.reports', ['type' => $type]))->assertOk();
        }
    }

    public function test_the_completion_report_counts_people_per_session_and_follows_filters(): void
    {
        $lnd = $this->lnd();
        $year = now()->year;
        $a = $this->makeSession('Alpha session', "$year-03-10");
        $this->makeSession('Culture session', "$year-04-10", ['focus' => 'Culture']);
        $done = $this->enrol($a);
        $this->enrol($a);
        $this->enrol($a, [], 'stl');
        $this->attend($a, $done);

        $page = $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion']));
        $page->assertOk()->assertSee('Alpha session')->assertSee('Culture session')->assertSee('33%');

        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion', 'focus' => 'Culture']))->assertSee('Culture session')->assertDontSee('Alpha session');
        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion', 'month' => 3]))->assertSee('Alpha session')->assertDontSee('Culture session');
        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion', 'company' => 'stl']))->assertSee('0%');
        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion', 'year' => $year - 1]))->assertDontSee('Alpha session');
    }

    public function test_survey_and_training_reports_show_response_rate_and_indexes(): void
    {
        $lnd = $this->lnd();
        [$pq, $mq] = $this->surveyed();
        $year = now()->year;
        $session = $this->makeSession('Surveyed session', "$year-02-10");
        $boss = User::factory()->create();
        $one = $this->enrol($session, ['manager_id' => $boss->id]);
        $two = $this->enrol($session, ['manager_id' => $boss->id]);
        $this->enrol($session);
        $surveys = app(SurveyService::class);
        $surveys->submit($session, $one, 'participant', [$pq->id => 4], null);
        $surveys->markNotAttended($session, $two);
        $surveys->submit($session, $boss, 'manager', [$mq->id => 5], null);

        $survey = $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'survey']));
        $survey->assertOk()->assertSee('Surveyed session')->assertSee('67%')->assertSee('4');
        $training = $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'training']));
        $training->assertSee('4')->assertSee('5')->assertSee('Content');
        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'impact']))->assertSee('Competence')->assertSee("$year-02");
        $this->actingAs($lnd)->get(route('sessions.reports'))->assertSee('4.00 / 5');
    }

    public function test_the_department_report_groups_seats_by_department(): void
    {
        $lnd = $this->lnd();
        $year = now()->year;
        $dept = Department::create(['name' => 'Supply Chain']);
        $session = $this->makeSession('Dept session', "$year-05-05");
        $a = $this->enrol($session, ['department_id' => $dept->id]);
        $this->enrol($session, ['department_id' => $dept->id]);
        $this->attend($session, $a);

        $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'department']))->assertOk()->assertSee('Supply Chain')->assertSee('50%');
    }

    public function test_reports_export_to_a_safe_csv(): void
    {
        $lnd = $this->lnd();
        $year = now()->year;
        $this->makeSession('=SUM(1,1) session', "$year-03-10");

        $response = $this->actingAs($lnd)->get(route('sessions.reports', ['type' => 'completion', 'format' => 'csv']))->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Session,Date,Focus,Participants', $csv);
        $this->assertStringContainsString("'=SUM(1,1) session", $csv);
    }

    public function test_a_mandatory_session_shows_in_the_compliance_report(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession('Fire safety', now()->toDateString(), ['mandatory' => true]);
        $other = $this->makeSession('Optional talk', now()->toDateString());
        $a = $this->enrol($session);
        $this->enrol($session);
        $this->enrol($other);
        $this->attend($session, $a);

        $this->assertTrue($session->item()->mandatory);
        $rows = app(ComplianceReport::class)->summary()->keyBy(fn ($r) => $r['item']->title);
        $this->assertSame(2, $rows['Fire safety']['assigned']);
        $this->assertSame(1, $rows['Fire safety']['completed']);
        $this->assertArrayNotHasKey('Optional talk', $rows->all());
        $this->assertSame(1, LearningRecord::where('status', 'completed')->count());
        $this->actingAs($lnd)->get(route('learning.compliance'))->assertOk()->assertSee('Fire safety');
    }

    public function test_the_form_saves_the_mandatory_flag(): void
    {
        $lnd = $this->lnd();
        $this->actingAs($lnd)->post(route('sessions.store'), ['title' => 'Must attend', 'mode' => 'offline', 'mandatory' => 1, 'trainer_id' => TrainingTrainer::create(['name' => 'T', 'type' => 'internal'])->id, 'batch_no' => 'B1', 'focus' => 'Competence', 'survey_start' => '2027-01-10', 'survey_expiry' => '2027-01-20', 'manager_survey_start' => '2027-01-10', 'manager_survey_expiry' => '2027-01-25', 'days' => [['date' => '2027-01-05', 'starts_at' => '10:00', 'ends_at' => '12:00']]]);

        $session = TrainingSession::where('title', 'Must attend')->firstOrFail();
        $this->assertTrue($session->mandatory);
        $this->assertTrue($session->item()->mandatory);
    }

    private function mailFixture(): array
    {
        $month = now()->addMonth()->format('Y-m');
        $session = $this->makeSession('June training', $month.'-12');
        $boss = User::factory()->create(['name' => 'Boss One']);
        $skipped = User::factory()->create(['name' => 'Boss Two', 'email' => 'excluded@example.com']);
        $this->enrol($session, ['name' => 'Rima', 'manager_id' => $boss->id]);
        $this->enrol($session, ['name' => 'Karim', 'manager_id' => $boss->id]);
        $this->enrol($session, ['name' => 'Salma', 'manager_id' => $skipped->id]);
        $this->enrol($session, ['name' => 'Nobody boss']);
        TrainingMailExclusion::create(['email' => 'Excluded@Example.com', 'active' => true]);

        return [$month, $boss, $skipped];
    }

    public function test_the_manager_mail_groups_people_per_manager_and_skips_exclusions(): void
    {
        [$month, $boss] = $this->mailFixture();

        $batch = app(ManagerMailer::class)->compile($month);

        $this->assertSame(2, $batch->messages()->count());
        $ready = $batch->messages()->where('manager_id', $boss->id)->first();
        $this->assertSame('pending', $ready->status);
        $this->assertEqualsCanonicalizing(['Rima', 'Karim'], $ready->items[0]['people']);
        $skipped = $batch->messages()->where('email', 'excluded@example.com')->first();
        $this->assertSame(['skipped', 'excluded'], [$skipped->status, $skipped->note]);

        $again = app(ManagerMailer::class)->compile($month);   // a draft is rebuilt, not doubled
        $this->assertSame(1, TrainingMailBatch::where('month', $month)->count());
        $this->assertNotSame($batch->id, $again->id);
    }

    public function test_sending_follows_the_delivery_mode(): void
    {
        Mail::fake();
        [$month, $boss] = $this->mailFixture();
        $mailer = app(ManagerMailer::class);

        config(['training.mail_mode' => 'log']);
        $result = $mailer->send($mailer->compile($month));
        $this->assertSame(['sent' => 1, 'failed' => 0], $result);
        Mail::assertNothingSent();

        config(['training.mail_mode' => 'redirect', 'training.mail_redirect' => 'test@example.com']);
        $mailer->send($mailer->compile($month));
        Mail::assertSent(TrainingCalendarMail::class, fn ($m) => $m->hasTo('test@example.com') && ! $m->hasTo($boss->email));

        config(['training.mail_mode' => 'live']);
        $batch = $mailer->compile($month);
        $mailer->send($batch);
        Mail::assertSent(TrainingCalendarMail::class, fn ($m) => $m->hasTo($boss->email));
        $this->assertSame('sent', $batch->fresh()->status);
        $this->assertSame(1, $batch->messages()->where('status', 'sent')->count());
    }

    public function test_the_manager_mail_screens_work_for_l_and_d(): void
    {
        $lnd = $this->lnd();
        [$month] = $this->mailFixture();
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('sessions.manager_mail'))->assertForbidden();
        $this->actingAs($lnd)->get(route('sessions.manager_mail'))->assertOk()->assertSee('log only');

        $response = $this->actingAs($lnd)->post(route('sessions.manager_mail.compile'), ['month' => $month]);
        $batch = TrainingMailBatch::firstOrFail();
        $response->assertRedirect(route('sessions.manager_mail.show', $batch->id));
        $this->actingAs($lnd)->get(route('sessions.manager_mail.show', $batch->id))->assertOk()->assertSee('Boss One')->assertSee('Rima')->assertSee('excluded');
        $this->actingAs($lnd)->post(route('sessions.manager_mail.compile'), ['month' => 'bad'])->assertSessionHasErrors('month');

        $this->actingAs($lnd)->post(route('sessions.manager_mail.send', $batch->id))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($lnd)->post(route('sessions.manager_mail.send', $batch->id))->assertStatus(422);   // a sent batch is final

        $this->actingAs($lnd)->post(route('sessions.manager_mail.exclusions.store'), ['email' => 'Another@Example.com', 'reason' => 'on leave'])->assertRedirect();
        $row = TrainingMailExclusion::where('email', 'another@example.com')->firstOrFail();
        $this->actingAs($lnd)->post(route('sessions.manager_mail.exclusions.toggle', $row->id));
        $this->assertFalse($row->fresh()->active);
        $this->actingAs($lnd)->delete(route('sessions.manager_mail.exclusions.destroy', $row->id));
        $this->assertNull($row->fresh());
    }
}
