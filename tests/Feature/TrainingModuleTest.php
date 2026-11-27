<?php

namespace Tests\Feature;

use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingMailExclusion;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Services\Training\LegacyImporter;
use App\Services\Training\LegacyReconciler;
use App\Support\Access;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TrainingModuleTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(array $attributes = []): TrainingSession
    {
        return TrainingSession::create($attributes + ['title' => 'Excel basics', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(4)]);
    }

    private function day(TrainingSession $session, string $date): TrainingSessionDay
    {
        return TrainingSessionDay::create(['session_id' => $session->id, 'date' => $date, 'starts_at' => '10:00:00', 'ends_at' => '13:00:00']);
    }

    public function test_a_session_is_a_learning_item_and_the_module_is_registered(): void
    {
        $session = $this->makeSession();

        $item = LearningItem::where('type', 'session')->where('source_id', $session->id)->first();
        $this->assertSame('training', $item->module);
        $this->assertSame('published', $item->status);
        $this->assertSame('training', app(ModuleRegistry::class)->forItemType('session')?->key());

        $session->update(['status' => 'cancelled']);
        $this->assertSame('archived', $item->fresh()->status);

        $session->delete();
        $this->assertNull(LearningItem::where('type', 'session')->where('source_id', $session->id)->first());
    }

    public function test_attending_every_day_completes_the_session(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession();
        $d1 = $this->day($session, now()->toDateString());
        $d2 = $this->day($session, now()->addDay()->toDateString());
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);

        $record = fn () => LearningRecord::where('user_id', $user->id)->where('learning_item_id', $session->item()->id)->first();

        $session->syncRecord($user->id);
        $this->assertSame('not_started', $record()->status);

        TrainingAttendance::create(['session_day_id' => $d1->id, 'user_id' => $user->id, 'marked_at' => now()]);
        $session->syncRecord($user->id);
        $this->assertSame('in_progress', $record()->status);
        $this->assertSame(50, (int) $record()->progress);

        TrainingAttendance::create(['session_day_id' => $d2->id, 'user_id' => $user->id, 'marked_at' => now()]);
        $session->syncRecord($user->id);
        $this->assertSame('completed', $record()->status);
        $this->assertNotNull($record()->completed_at);
    }

    public function test_a_session_without_days_cannot_be_completed_by_attendance(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession();

        $this->assertSame('not_started', $session->syncRecord($user->id)->status);
    }

    public function test_learners_see_only_their_sessions_and_staff_see_all(): void
    {
        Access::seed();
        $mine = $this->makeSession(['title' => 'My session']);
        $other = $this->makeSession(['title' => 'Somebody elses session']);
        $user = User::factory()->create();
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $user->id]);

        // learners find their sessions in My learning; the /sessions list is the staff view
        $this->actingAs($user)->get(route('sessions.index'))->assertRedirect(route('enrolled_courses', ['tab' => 'sessions']));
        $this->get(route('enrolled_courses', ['tab' => 'sessions']))->assertOk()->assertSee('My session')->assertDontSee('Somebody elses session');
        $this->actingAs($user)->get(route('sessions.show', $mine->id))->assertOk()->assertSee('My session');
        $this->actingAs($user)->get(route('sessions.show', $other->id))->assertNotFound();

        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $this->actingAs($lnd)->get(route('sessions.index'))->assertOk()->assertSee('My session')->assertSee('Somebody elses session');
        $this->actingAs($lnd)->get(route('sessions.show', $other->id))->assertOk()->assertSee('Participants');
    }

    public function test_the_trainer_assigned_to_a_session_sees_its_roster_only(): void
    {
        $trainerUser = User::factory()->create();
        $trainer = TrainingTrainer::create(['name' => 'Trainer', 'type' => 'internal', 'user_id' => $trainerUser->id]);
        $own = $this->makeSession(['title' => 'Trainer led', 'trainer_id' => $trainer->id]);
        $foreign = $this->makeSession(['title' => 'Not mine']);
        $learner = User::factory()->create(['name' => 'Rima Learner']);
        TrainingParticipant::create(['session_id' => $own->id, 'user_id' => $learner->id]);

        $this->actingAs($trainerUser)->get(route('enrolled_courses', ['tab' => 'sessions']))->assertOk()->assertSee('Trainer led')->assertSee('Sessions I run')->assertDontSee('Not mine');
        $this->actingAs($trainerUser)->get(route('sessions.show', $own->id))->assertOk()->assertSee('Rima Learner');
        $this->actingAs($trainerUser)->get(route('sessions.show', $foreign->id))->assertNotFound();
    }

    public function test_draft_sessions_are_hidden_from_learners(): void
    {
        $user = User::factory()->create();
        $draft = $this->makeSession(['title' => 'Secret draft', 'status' => 'draft']);
        TrainingParticipant::create(['session_id' => $draft->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('sessions.show', $draft->id))->assertNotFound();
        $this->actingAs($user)->get(route('sessions.index'))->assertDontSee('Secret draft');
    }

    public function test_the_header_and_my_learning_show_sessions(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession(['title' => 'Header check']);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('enrolled_courses'))->assertOk()->assertSee(route('sessions.index'), false)->assertSee('Header check');
    }

    private function legacy(): Connection
    {
        config(['database.connections.legacy_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        $db = DB::connection('legacy_test');
        $schema = Schema::connection('legacy_test');
        $schema->create('users', function (Blueprint $t) {
            $t->id();
            $t->string('email');
        });
        $schema->create('trainers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('institute')->nullable();
            $t->string('type')->nullable();
            $t->integer('status')->default(1);
        });
        $schema->create('trainings', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('batch_no')->nullable();
            $t->string('start_date_time')->nullable();
            $t->string('end_date_time')->nullable();
            $t->text('description')->nullable();
            $t->string('mode')->default('offline');
            $t->string('location')->nullable();
            $t->text('outline')->nullable();
            $t->string('trainer')->nullable();
            $t->integer('trainer_id')->nullable();
            $t->string('category')->nullable();
            $t->text('summary')->nullable();
            $t->string('attendance_pin')->nullable();
            $t->string('pin_generated_at')->nullable();
            $t->integer('pin_expiry')->nullable();
            $t->string('survey_start_date')->nullable();
            $t->string('survey_expiry_date')->nullable();
            $t->string('survey_start_date_supervisor')->nullable();
            $t->string('survey_expiry_date_supervisor')->nullable();
        });
        $schema->create('training_days', function (Blueprint $t) {
            $t->id();
            $t->integer('training_id');
            $t->string('date');
            $t->string('start_time')->nullable();
            $t->string('end_time')->nullable();
        });
        $schema->create('trainees', function (Blueprint $t) {
            $t->id();
            $t->integer('training_id');
            $t->string('trainee_name')->nullable();
            $t->string('trainee_email');
            $t->integer('company')->default(1);
        });
        $schema->create('training_attendances', function (Blueprint $t) {
            $t->id();
            $t->integer('trainee_id');
            $t->integer('training_id');
            $t->integer('training_days_id');
            $t->integer('created_by')->nullable();
            $t->string('created_at')->nullable();
        });
        $schema->create('kpis', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->decimal('weight', 5, 2)->default(1);
        });
        $schema->create('survey_questions', function (Blueprint $t) {
            $t->id();
            $t->string('training_category')->nullable();
            $t->text('question');
            $t->integer('kpi_id');
            $t->string('for_whom')->default('trainee');
        });
        $schema->create('submissions', function (Blueprint $t) {
            $t->id();
            $t->string('user_email');
            $t->integer('training_id');
            $t->integer('status_flag')->default(0);
            $t->string('mail_sent_at')->nullable();
            $t->string('submission_date_time')->nullable();
            $t->decimal('average_index', 5, 2)->nullable();
            $t->text('kpis')->nullable();
            $t->text('open_text')->nullable();
            $t->string('role')->default('trainee');
        });
        $schema->create('hod_email_exclusions', function (Blueprint $t) {
            $t->id();
            $t->string('email');
            $t->string('name')->nullable();
            $t->string('reason')->nullable();
            $t->boolean('is_active')->default(true);
        });
        $schema->create('responses', function (Blueprint $t) {
            $t->id();
            $t->integer('submission_id');
            $t->integer('question_id');
            $t->string('answer');
        });

        $db->table('users')->insert([['id' => 10, 'email' => ' Rima@Example.com '], ['id' => 11, 'email' => 'karim@example.com'], ['id' => 12, 'email' => 'boss@example.com']]);
        $db->table('trainers')->insert(['id' => 1, 'name' => 'Ms Trainer', 'email' => 'rima@example.com', 'type' => 'Internal', 'status' => 1]);
        foreach ([
            ['id' => 1, 'name' => 'Leadership 101', 'start_date_time' => '2026-03-02 10:00:00', 'end_date_time' => '2026-03-03 13:00:00', 'category' => 'Leadership', 'trainer_id' => 1, 'attendance_pin' => '123456',
                'survey_start_date' => '2026-03-04', 'survey_expiry_date' => '2026-03-20', 'survey_start_date_supervisor' => '0000-00-00', 'survey_expiry_date_supervisor' => '0000-00-00'],
            ['id' => 2, 'name' => 'No days training', 'start_date_time' => '2026-04-01 09:00:00', 'end_date_time' => '2026-04-01 17:00:00', 'category' => 'Competence'],
        ] as $row) {
            $db->table('trainings')->insert($row);
        }
        $db->table('training_days')->insert([['id' => 1, 'training_id' => 1, 'date' => '2026-03-02'], ['id' => 2, 'training_id' => 1, 'date' => '2026-03-03']]);
        $db->table('trainees')->insert([
            ['id' => 1, 'training_id' => 1, 'trainee_email' => 'rima@example.com', 'company' => 1], ['id' => 2, 'training_id' => 1, 'trainee_email' => 'karim@example.com', 'company' => 3],
            ['id' => 3, 'training_id' => 2, 'trainee_email' => 'rima@example.com', 'company' => 1], ['id' => 4, 'training_id' => 1, 'trainee_email' => 'nobody@example.com', 'company' => 2],
        ]);
        $db->table('training_attendances')->insert([['trainee_id' => 10, 'training_id' => 1, 'training_days_id' => 1], ['trainee_id' => 10, 'training_id' => 1, 'training_days_id' => 2], ['trainee_id' => 11, 'training_id' => 1, 'training_days_id' => 1]]);
        $db->table('hod_email_exclusions')->insert(['id' => 1, 'email' => ' Boss@Example.com ', 'reason' => 'on leave', 'is_active' => 1]);
        $db->table('kpis')->insert(['id' => 1, 'name' => 'Content', 'weight' => 5]);
        $db->table('survey_questions')->insert([['id' => 1, 'question' => 'Was it useful?', 'kpi_id' => 1, 'for_whom' => 'trainee', 'training_category' => 'Leadership'], ['id' => 2, 'question' => 'Did it help?', 'kpi_id' => 1, 'for_whom' => 'hod', 'training_category' => null]]);
        foreach ([
            ['id' => 1, 'user_email' => 'rima@example.com', 'training_id' => 1, 'status_flag' => 1, 'average_index' => 5.0, 'kpis' => '{"1": 5}', 'open_text' => 'Good', 'role' => 'trainee', 'submission_date_time' => '2026-03-05 10:00:00'],
            ['id' => 2, 'user_email' => 'boss@example.com', 'training_id' => 1, 'status_flag' => 0, 'role' => 'supervisor'],
            ['id' => 3, 'user_email' => 'karim@example.com', 'training_id' => 1, 'status_flag' => 2, 'role' => 'trainee'],
        ] as $row) {
            $db->table('submissions')->insert($row);
        }
        $db->table('responses')->insert([['submission_id' => 1, 'question_id' => 1, 'answer' => '4'], ['submission_id' => 1, 'question_id' => 1, 'answer' => '5'], ['submission_id' => 99, 'question_id' => 1, 'answer' => '3']]);

        return $db;
    }

    public function test_the_legacy_import_matches_people_by_email_and_can_be_repeated(): void
    {
        $rima = User::factory()->create(['email' => 'rima@example.com']);
        $karim = User::factory()->create(['email' => 'karim@example.com']);
        User::factory()->create(['email' => 'boss@example.com']);
        $legacy = $this->legacy();

        $report = (new LegacyImporter($legacy))->run();
        $again = (new LegacyImporter($legacy))->run();

        $this->assertSame($report['counts'], $again['counts']);
        $this->assertSame(2, TrainingSession::count());
        $this->assertSame(2, TrainingSessionDay::count());
        $this->assertSame(3, TrainingParticipant::count());
        $this->assertSame(1, $report['counts']['participants skipped']);
        $this->assertArrayHasKey('participants without a portal account', $report['issues']);
        $this->assertSame('ezone', TrainingParticipant::where('user_id', $karim->id)->value('company'));

        $leadership = TrainingSession::where('legacy_id', 1)->first();
        $this->assertSame('pin', TrainingAttendance::where('user_id', $rima->id)->first()->method);
        $this->assertNull($leadership->manager_survey_start);   // 0000-00-00 is "no date"
        $this->assertSame(TrainingTrainer::where('legacy_id', 1)->value('id'), $leadership->trainer_id);
        $this->assertSame($rima->id, TrainingTrainer::where('legacy_id', 1)->value('user_id'));

        // attended both days -> completed; one of two -> in progress; session without day rows stays not started
        $status = fn (User $u, int $legacyId) => LearningRecord::where('user_id', $u->id)->where('learning_item_id', TrainingSession::where('legacy_id', $legacyId)->first()->item()->id)->value('status');
        $this->assertSame('completed', $status($rima, 1));
        $this->assertSame('in_progress', $status($karim, 1));
        $this->assertSame('not_started', $status($rima, 2));

        $this->assertSame(3, DB::table('training_survey_submissions')->count());
        $this->assertSame('not_attended', DB::table('training_survey_submissions')->where('email', 'karim@example.com')->value('status'));
        $this->assertSame('manager', DB::table('training_survey_submissions')->where('email', 'boss@example.com')->value('audience'));
        $this->assertSame('boss@example.com', TrainingMailExclusion::value('email'));
        $this->assertSame(1, DB::table('training_survey_answers')->count());   // duplicate answer collapsed, orphan skipped
        $this->assertSame('5', DB::table('training_survey_answers')->value('answer'));
        $this->assertSame(5.0, (float) DB::table('training_survey_submissions')->where('email', 'rima@example.com')->value('average_index'));
    }

    public function test_the_reconciliation_confirms_a_complete_import_and_spots_a_gap(): void
    {
        User::factory()->create(['email' => 'rima@example.com']);
        User::factory()->create(['email' => 'karim@example.com']);
        User::factory()->create(['email' => 'boss@example.com']);
        $legacy = $this->legacy();
        (new LegacyImporter($legacy))->run();

        $report = (new LegacyReconciler($legacy))->run();
        $this->assertTrue($report['ok']);
        $this->assertSame(0, $report['index_mismatches']);
        $byTable = collect($report['rows'])->keyBy('table');
        $this->assertSame(2, $byTable['trainings']['portal']);
        $this->assertSame(1, $byTable['trainees']['missing']);   // the e-mail with no portal account

        $this->artisan('training:reconcile', ['--connection' => 'legacy_test'])->assertSuccessful();

        TrainingSessionDay::where('legacy_id', 1)->delete();
        DB::table('training_survey_submissions')->where('email', 'rima@example.com')->update(['average_index' => 1.0]);
        $broken = (new LegacyReconciler($legacy))->run();
        $this->assertFalse($broken['ok']);
        $this->assertSame(1, collect($broken['rows'])->firstWhere('table', 'training_days')['missing']);
        $this->assertSame(1, $broken['index_mismatches']);
        $this->artisan('training:reconcile', ['--connection' => 'legacy_test'])->assertFailed();
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        User::factory()->create(['email' => 'rima@example.com']);
        $legacy = $this->legacy();

        $report = (new LegacyImporter($legacy))->run(true);

        $this->assertTrue($report['dry_run']);
        $this->assertSame(2, $report['counts']['sessions']);
        $this->assertSame(0, TrainingSession::count());
        $this->assertSame(0, LearningItem::where('type', 'session')->count());
        $this->assertSame(0, DB::table('training_survey_submissions')->count());
    }
}
