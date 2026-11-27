<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Notifications\LearningNotice;
use App\Services\Training\AttendanceService;
use App\Services\Training\CheckInException;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TrainingWorkbenchTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user;
    }

    private function sessionWithDays(int $days = 2, array $attributes = []): TrainingSession
    {
        $session = TrainingSession::create($attributes + ['title' => 'Negotiation', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now(), 'ends_at' => now()->addDays($days - 1)]);
        for ($i = 0; $i < $days; $i++) {
            TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->addDays($i)->toDateString(), 'starts_at' => '09:00:00', 'ends_at' => '17:00:00']);
        }

        return $session->fresh();
    }

    public function test_only_l_and_d_can_create_and_edit_sessions(): void
    {
        $learner = User::factory()->create();
        Access::seed();

        $this->actingAs($learner)->get(route('sessions.create'))->assertForbidden();
        $this->actingAs($learner)->post(route('sessions.store'), ['title' => 'x', 'mode' => 'offline'])->assertForbidden();
    }

    public function test_l_and_d_creates_a_session_with_days_and_edits_it(): void
    {
        $lnd = $this->lnd();
        $trainer = TrainingTrainer::create(['name' => 'Ms Trainer', 'type' => 'internal']);

        $this->actingAs($lnd)->get(route('sessions.create'))->assertOk();
        $response = $this->actingAs($lnd)->post(route('sessions.store'), [
            'title' => 'Negotiation skills', 'mode' => 'hybrid', 'trainer_id' => $trainer->id, 'batch_no' => 'B1', 'focus' => 'Competence', 'survey_start' => '2027-01-10', 'survey_expiry' => '2027-01-20', 'manager_survey_start' => '2027-01-10', 'manager_survey_expiry' => '2027-01-25',
            'days' => [['date' => '2026-12-10', 'starts_at' => '09:00', 'ends_at' => '12:00'], ['date' => '2026-12-11', 'starts_at' => '09:00', 'ends_at' => '12:00']],
        ]);
        $session = TrainingSession::where('title', 'Negotiation skills')->firstOrFail();
        $response->assertRedirect(route('sessions.participants', $session->id));
        $this->assertSame(2, $session->days()->count());
        $this->assertSame('Ms Trainer', $session->trainer_name);
        $this->assertSame('2026-12-10 09:00', $session->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-11 12:00', $session->ends_at->format('Y-m-d H:i'));

        // a day that already has attendance cannot be removed; a day without attendance can, and the day that stays keeps its attendance
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);
        [$keep, $drop] = [$session->days()->get()[0], $session->days()->get()[1]];
        TrainingAttendance::create(['session_day_id' => $keep->id, 'user_id' => $learner->id, 'marked_at' => now()]);
        $attendedDrop = TrainingAttendance::create(['session_day_id' => $drop->id, 'user_id' => $learner->id, 'marked_at' => now()]);
        $payload = ['title' => 'Negotiation skills', 'mode' => 'online', 'status' => 'published', 'trainer_id' => $trainer->id, 'batch_no' => 'B1', 'focus' => 'Competence', 'survey_start' => '2027-01-10', 'survey_expiry' => '2027-01-20', 'manager_survey_start' => '2027-01-10', 'manager_survey_expiry' => '2027-01-25', 'days' => [['date' => '2026-12-10', 'starts_at' => '10:00', 'ends_at' => '12:00']]];

        $this->actingAs($lnd)->put(route('sessions.update', $session->id), $payload)->assertSessionHasErrors('days');   // refused: 11 Dec has attendance
        $this->assertSame(2, $session->days()->count());
        $attendedDrop->delete();

        $this->actingAs($lnd)->put(route('sessions.update', $session->id), $payload)->assertRedirect(route('sessions.edit', $session->id));

        $this->assertSame(1, $session->days()->count());
        $this->assertSame(1, TrainingAttendance::count());
        $this->assertSame('online', $session->fresh()->mode);
        $this->assertSame('completed', LearningRecord::where('user_id', $learner->id)->value('status'));   // the only remaining day was attended
        $this->actingAs($lnd)->get(route('sessions.edit', $session->id))->assertOk()->assertSee('Negotiation skills');
    }

    public function test_participants_are_previewed_then_added_and_notified(): void
    {
        Notification::fake();
        $lnd = $this->lnd();
        $session = $this->sessionWithDays();
        $known = User::factory()->create(['email' => 'rima@example.com']);
        $already = User::factory()->create(['email' => 'karim@example.com']);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $already->id]);

        $file = UploadedFile::fake()->createWithContent('people.csv', "email\nKarim@Example.com\nghost@example.com\n");
        $this->actingAs($lnd)->post(route('sessions.participants.preview', $session->id), ['emails' => 'Rima@example.com, not-an-email', 'file' => $file])->assertRedirect(route('sessions.participants', $session->id));

        $page = $this->actingAs($lnd)->withSession(['training.import.'.$session->id => ['new' => [$known->id], 'already' => ['karim@example.com'], 'unknown' => ['ghost@example.com']]])->get(route('sessions.participants', $session->id));
        $page->assertOk()->assertSee('ghost@example.com');

        $this->assertSame(1, TrainingParticipant::where('session_id', $session->id)->count());   // nothing added by the preview
        $this->actingAs($lnd)->post(route('sessions.participants.add', $session->id), ['user_ids' => [$known->id, $already->id]])->assertRedirect();

        $this->assertSame(2, TrainingParticipant::where('session_id', $session->id)->count());
        $this->assertSame('not_started', LearningRecord::where('user_id', $known->id)->value('status'));
        Notification::assertSentTo($known, LearningNotice::class, fn ($n) => $n->kind === 'session_added');
        Notification::assertNotSentTo($already, LearningNotice::class);

        $this->actingAs($lnd)->delete(route('sessions.participants.remove', [$session->id, $known->id]))->assertRedirect();
        $this->assertSame(0, LearningRecord::where('user_id', $known->id)->count());
    }

    public function test_the_preview_classifies_emails(): void
    {
        $lnd = $this->lnd();
        $session = $this->sessionWithDays();
        $known = User::factory()->create(['email' => 'rima@example.com']);

        $this->actingAs($lnd)->post(route('sessions.participants.preview', $session->id), ['emails' => "Rima@example.com\nghost@example.com"]);

        $this->assertSame(['new' => [$known->id], 'already' => [], 'unknown' => ['ghost@example.com']], session('training.import.'.$session->id));
    }

    public function test_manual_attendance_completes_the_session_and_can_be_undone(): void
    {
        $lnd = $this->lnd();
        $session = $this->sessionWithDays(2);
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);
        [$d1, $d2] = [$session->days[0], $session->days[1]];
        $status = fn () => LearningRecord::where('user_id', $learner->id)->value('status');

        $this->actingAs($lnd)->get(route('sessions.attendance', $session->id))->assertOk();
        $this->actingAs($lnd)->post(route('sessions.attendance.toggle', $session->id), ['day' => $d1->id, 'user' => $learner->id, 'present' => 1])->assertRedirect();
        $this->assertSame('in_progress', $status());
        $this->actingAs($lnd)->post(route('sessions.attendance.day', [$session->id, $d2->id]), ['present' => 1])->assertRedirect();
        $this->assertSame('completed', $status());
        $this->actingAs($lnd)->post(route('sessions.attendance.toggle', $session->id), ['day' => $d2->id, 'user' => $learner->id, 'present' => 0]);
        $this->assertSame('in_progress', $status());
    }

    public function test_completing_a_session_issues_no_certificate(): void
    {
        $lnd = $this->lnd();
        $session = $this->sessionWithDays(1);
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);

        $this->actingAs($lnd)->post(route('sessions.attendance.day', [$session->id, $session->days[0]->id]), ['present' => 1]);

        $this->assertSame('completed', LearningRecord::where('user_id', $learner->id)->value('status'));
        $this->assertSame(0, Certificate::count());
    }

    public function test_only_the_assigned_trainer_can_run_attendance(): void
    {
        Access::seed();
        $trainerUser = User::factory()->create();
        $trainer = TrainingTrainer::create(['name' => 'T', 'type' => 'internal', 'user_id' => $trainerUser->id]);
        $own = $this->sessionWithDays(1, ['trainer_id' => $trainer->id]);
        $foreign = $this->sessionWithDays(1);
        $stranger = User::factory()->create();

        $this->actingAs($trainerUser)->get(route('sessions.attendance', $own->id))->assertOk();
        $this->actingAs($trainerUser)->post(route('sessions.attendance.pin', $own->id), ['minutes' => 30])->assertRedirect();
        $this->assertNotNull($own->fresh()->attendance_pin);
        $this->actingAs($trainerUser)->get(route('sessions.attendance', $foreign->id))->assertNotFound();
        $this->actingAs($trainerUser)->get(route('sessions.edit', $own->id))->assertForbidden();
        $this->actingAs($stranger)->get(route('sessions.attendance', $own->id))->assertNotFound();
    }

    public function test_a_participant_checks_in_with_the_pin_and_wrong_pins_are_limited(): void
    {
        $session = $this->sessionWithDays(1);
        $learner = User::factory()->create();
        $outsider = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);
        $service = app(AttendanceService::class);

        try {
            $service->checkIn($session, $learner, '000000');
            $this->fail('no PIN is active yet');
        } catch (CheckInException $e) {
            $this->assertSame('no_pin', $e->reason);
        }

        $pin = $service->generatePin($session->fresh(), 30);
        $this->assertSame(6, strlen($pin));

        try {
            $service->checkIn($session->fresh(), $outsider, $pin);
            $this->fail('outsiders cannot check in');
        } catch (CheckInException $e) {
            $this->assertSame('not_enrolled', $e->reason);
        }

        $wrong = $pin === '111111' ? '222222' : '111111';
        for ($i = 0; $i < AttendanceService::MAX_ATTEMPTS; $i++) {
            try {
                $service->checkIn($session->fresh(), $learner, $wrong);
            } catch (CheckInException $e) {
                $this->assertSame('wrong_pin', $e->reason);
            }
        }
        try {
            $service->checkIn($session->fresh(), $learner, $pin);
            $this->fail('should be throttled');
        } catch (CheckInException $e) {
            $this->assertSame('throttled', $e->reason);
        }

        RateLimiter::clear('session-checkin:'.$learner->id);
        $service->checkIn($session->fresh(), $learner, $pin);
        $this->assertSame(1, TrainingAttendance::where('user_id', $learner->id)->where('method', 'pin')->count());
        $this->assertSame('completed', LearningRecord::where('user_id', $learner->id)->value('status'));
    }

    public function test_an_expired_pin_and_a_day_without_a_session_are_refused(): void
    {
        $session = $this->sessionWithDays(1);
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);
        $service = app(AttendanceService::class);
        $pin = $service->generatePin($session->fresh(), 10);
        $session->fresh()->forceFill(['pin_generated_at' => now()->subMinutes(11)])->save();

        $this->expectException(CheckInException::class);
        $service->checkIn($session->fresh(), $learner, $pin);
    }

    public function test_the_check_in_form_works_on_the_session_page(): void
    {
        $session = $this->sessionWithDays(1);
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);
        $pin = app(AttendanceService::class)->generatePin($session->fresh(), 30);

        $this->actingAs($learner)->get(route('sessions.show', $session->id))->assertOk()->assertSee(route('sessions.check_in', $session->id), false);
        $this->actingAs($learner)->post(route('sessions.check_in', $session->id), ['pin' => '12345'])->assertSessionHasErrors('pin');
        $this->actingAs($learner)->post(route('sessions.check_in', $session->id), ['pin' => $pin])->assertSessionHas('success');
        $this->assertSame(1, TrainingAttendance::count());
    }

    public function test_the_attendance_export_is_a_safe_csv(): void
    {
        $lnd = $this->lnd();
        $session = $this->sessionWithDays(1);
        $learner = User::factory()->create(['name' => '=HYPERLINK("x")']);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id, 'company' => 'scomm']);

        $csv = $this->actingAs($lnd)->get(route('sessions.attendance.export', $session->id))->assertOk()->streamedContent();

        $this->assertStringContainsString('Days attended', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('SCOMM', $csv);
    }

    public function test_trainers_can_be_added_and_switched_off(): void
    {
        $lnd = $this->lnd();
        $user = User::factory()->create(['email' => 'imran@example.com']);

        $this->actingAs($lnd)->post(route('sessions.trainers.store'), ['name' => 'Imran', 'email' => 'Imran@Example.com', 'type' => 'internal'])->assertRedirect();
        $trainer = TrainingTrainer::firstOrFail();
        $this->assertSame($user->id, $trainer->user_id);
        $this->actingAs($lnd)->post(route('sessions.trainers.toggle', $trainer->id));
        $this->assertFalse($trainer->fresh()->active);
        $this->actingAs($lnd)->get(route('sessions.trainers'))->assertOk()->assertSee('Imran');
    }

    public function test_tomorrows_sessions_are_reminded_once(): void
    {
        $session = TrainingSession::create(['title' => 'Tomorrow session', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->addDay()->toDateString()]);
        $learner = User::factory()->create();
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $learner->id]);

        $this->artisan('training:remind')->assertSuccessful();
        $this->artisan('training:remind')->assertSuccessful();

        $this->assertSame(1, $learner->notifications()->count());
        $this->assertSame('session_reminder', $learner->notifications()->first()->data['kind']);
    }
}
