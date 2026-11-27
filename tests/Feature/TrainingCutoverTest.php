<?php

namespace Tests\Feature;

use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveyQuestion;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrainingCutoverTest extends TestCase
{
    use RefreshDatabase;

    private function legacySession(int $legacyId = 41): TrainingSession
    {
        return TrainingSession::create(['title' => 'Old training', 'mode' => 'offline', 'status' => 'published', 'starts_at' => '2026-03-02 10:00', 'legacy_id' => $legacyId]);
    }

    public function test_old_urls_redirect_to_their_new_pages(): void
    {
        $user = User::factory()->create();
        $session = $this->legacySession();

        foreach ([
            '/surveys' => route('sessions.surveys'), '/my-attendances' => route('sessions.index'), '/trainings' => route('sessions.index'), '/trainers' => route('sessions.trainers'),
            '/kpis' => route('sessions.questions'), '/hod-notifications' => route('sessions.manager_mail'), '/report/learning-impact' => route('sessions.reports', ['type' => 'impact']),
            '/report/submission' => route('sessions.reports', ['type' => 'survey']), '/report/department' => route('sessions.reports', ['type' => 'department']),
            '/trainings/41' => route('sessions.show', $session->id), '/trainings/41/attendance' => route('sessions.attendance', $session->id),
            '/surveys/41/take' => route('sessions.survey', $session->id), '/surveys/team/41' => route('sessions.team_survey', $session->id),
            '/trainings/999' => route('sessions.index'),
        ] as $old => $new) {
            $this->actingAs($user)->get($old)->assertRedirect($new);
        }
    }

    public function test_old_urls_ask_you_to_sign_in_first(): void
    {
        $this->get('/trainings/41')->assertRedirect(route('login'));
        $this->get('/surveys')->assertRedirect(route('login'));
    }

    public function test_the_old_open_trainings_endpoint_now_needs_the_api_token(): void
    {
        config(['lms.api_token' => 'test-token']);
        $person = User::factory()->create(['email' => 'rima@example.com']);
        $trainerUser = User::factory()->create(['email' => 'imran@example.com']);
        $trainer = TrainingTrainer::create(['name' => 'Imran', 'email' => 'imran@example.com', 'type' => 'internal', 'user_id' => $trainerUser->id]);
        $mine = TrainingSession::create(['title' => 'Excel', 'batch_no' => '7', 'mode' => 'offline', 'status' => 'published', 'starts_at' => '2026-03-02 10:00', 'trainer_id' => $trainer->id]);
        $other = TrainingSession::create(['title' => 'Other year', 'mode' => 'offline', 'status' => 'published', 'starts_at' => '2025-03-02 10:00']);
        TrainingSession::create(['title' => 'Draft', 'mode' => 'offline', 'status' => 'draft', 'starts_at' => '2026-04-02 10:00']);
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $person->id]);
        TrainingParticipant::create(['session_id' => $other->id, 'user_id' => $person->id]);

        $this->getJson('/api/trainings?email=rima@example.com&year=2026')->assertUnauthorized();
        $this->getJson('/api/v1/trainings?email=rima@example.com&year=2026')->assertUnauthorized();
        $this->getJson('/api/trainings?email=rima@example.com&year=2026', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

        $headers = ['Authorization' => 'Bearer test-token'];
        $this->getJson('/api/trainings?email=rima@example.com&year=2026', $headers)->assertOk()
            ->assertJsonPath('data.as_trainee.0.name', 'Excel')->assertJsonPath('data.as_trainee.0.batch_no', '7')->assertJsonCount(1, 'data.as_trainee')->assertJsonCount(0, 'data.as_trainer');
        $this->getJson('/api/v1/trainings?email=imran@example.com&year=2026', $headers)->assertOk()->assertJsonCount(1, 'data.as_trainer')->assertJsonCount(0, 'data.as_trainee');
        $this->getJson('/api/v1/trainings?email=nobody@example.com&year=2026', $headers)->assertOk()->assertJsonCount(0, 'data.as_trainee');
        $this->getJson('/api/v1/trainings?email=bad&year=26', $headers)->assertStatus(422);
    }

    public function test_the_session_pages_do_not_grow_with_the_number_of_sessions(): void
    {
        Access::seed();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $boss = User::factory()->create();
        $first = $this->populate($lnd, 3, $boss);
        $small = $this->counts($lnd, $first);

        $last = $this->populate($lnd, 12, $boss);
        $large = $this->counts($lnd, $last);

        foreach ($small as $page => $count) {
            $this->assertLessThanOrEqual($count + 2, $large[$page], "{$page}: {$count} queries with 3 sessions, {$large[$page]} with 15 (N+1?)");
            $this->assertLessThan(40, $large[$page], "{$page} used {$large[$page]} queries");
        }
    }

    private function populate(User $lnd, int $n, User $boss): TrainingSession
    {
        $last = null;
        foreach (range(1, $n) as $i) {
            $last = TrainingSession::create(['title' => "S{$i}".uniqid(), 'mode' => 'offline', 'status' => 'published', 'focus' => 'Competence', 'starts_at' => now()->addDays($i), 'ends_at' => now()->addDays($i),
                'survey_start' => now()->subDay()->toDateString(), 'survey_expiry' => now()->addDays(9)->toDateString(), 'manager_survey_start' => now()->subDay()->toDateString(), 'manager_survey_expiry' => now()->addDays(9)->toDateString()]);
            TrainingSessionDay::create(['session_id' => $last->id, 'date' => now()->addDays($i)->toDateString()]);
            foreach (range(1, 3) as $p) {
                $person = User::factory()->create(['manager_id' => $boss->id]);
                TrainingParticipant::create(['session_id' => $last->id, 'user_id' => $person->id, 'company' => 'scomm']);
            }
            TrainingParticipant::create(['session_id' => $last->id, 'user_id' => $lnd->id]);
            TrainingParticipant::create(['session_id' => $last->id, 'user_id' => $boss->id]);
        }

        return $last;
    }

    /** @return array<string, int> */
    private function counts(User $lnd, TrainingSession $session): array
    {
        $urls = [
            'index' => route('sessions.index'), 'calendar' => route('sessions.calendar'), 'show' => route('sessions.show', $session->id), 'surveys' => route('enrolled_courses', ['tab' => 'surveys']),
            'attendance' => route('sessions.attendance', $session->id), 'participants' => route('sessions.participants', $session->id),
            'overview' => route('sessions.reports'), 'completion' => route('sessions.reports', ['type' => 'completion']), 'survey report' => route('sessions.reports', ['type' => 'survey']), 'department' => route('sessions.reports', ['type' => 'department']),
        ];
        $counts = [];
        foreach ($urls as $name => $url) {
            $this->actingAs($lnd)->get($url)->assertOk();   // warm caches
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            $counts[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $counts;
    }

    public function test_the_session_pages_meet_basic_accessibility_rules(): void
    {
        Access::seed();
        $lnd = User::factory()->create();
        $lnd->assignRole(Access::LND_ADMIN);
        $boss = User::factory()->create();
        $session = $this->populate($lnd, 2, $boss);
        TrainingKpi::create(['name' => 'Content', 'weight' => 1]);
        TrainingSurveyQuestion::create(['kpi_id' => 1, 'focus' => 'Competence', 'audience' => 'participant', 'question' => 'Useful?']);

        $urls = [
            route('sessions.index'), route('sessions.calendar'), route('sessions.show', $session->id), route('sessions.create'), route('sessions.edit', $session->id),
            route('sessions.participants', $session->id), route('sessions.attendance', $session->id), route('sessions.results', $session->id), route('sessions.trainers'),
            route('sessions.questions'), route('enrolled_courses', ['tab' => 'surveys']), route('sessions.survey', $session->id), route('sessions.reports'), route('sessions.reports', ['type' => 'completion']), route('sessions.manager_mail'),
        ];

        foreach ($urls as $url) {
            $html = $this->actingAs($lnd)->get($url)->assertOk()->getContent();
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xp = new \DOMXPath($doc);

            $this->assertSame(1, $xp->query('//h1')->length, "{$url}: exactly one h1");
            $this->assertNotEmpty($doc->documentElement->getAttribute('lang'), "{$url}: html lang");
            foreach ($xp->query('//img[not(@alt)]') as $img) {
                $this->fail("{$url}: image without alt");
            }
            foreach ($xp->query('//input[not(@type="hidden") and not(@type="submit")]|//select|//textarea') as $field) {
                /** @var \DOMElement $field */
                $id = $field->getAttribute('id');
                $labelled = $field->getAttribute('aria-label') !== '' || $field->getAttribute('aria-labelledby') !== ''
                    || ($id !== '' && $xp->query('//label[@for="'.$id.'"]')->length > 0)
                    || $xp->query('ancestor::label', $field)->length > 0
                    || $field->getAttribute('type') === 'search';
                $this->assertTrue($labelled, "{$url}: unlabelled ".$field->nodeName.' name='.$field->getAttribute('name'));
            }
            foreach ($xp->query('//button') as $button) {
                $this->assertTrue(trim($button->textContent) !== '' || $button->getAttribute('aria-label') !== '' || $button->getAttribute(':aria-label') !== '', "{$url}: button without a name");
            }
        }
    }
}
