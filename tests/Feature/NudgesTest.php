<?php

namespace Tests\Feature;

use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Services\Home\Widgets\SquizWidget;
use App\Services\Nudges;
use App\Services\Training\AttendanceService;
use App\Support\Access;
use App\Support\Squiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NudgesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
        Cache::flush();
    }

    /** @return array{0: User, 1: TrainingSession} */
    private function sessionToday(bool $pinLive = true): array
    {
        $user = User::factory()->create();
        $session = TrainingSession::create(['title' => 'Workshop', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->toDateString(), 'starts_at' => '10:00:00']);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);
        $pinLive && app(AttendanceService::class)->generatePin($session, 30);

        return [$user, $session->fresh()];
    }

    public function test_a_live_pin_shows_a_check_in_pop_up_and_the_pin_checks_them_in(): void
    {
        [$user, $session] = $this->sessionToday();

        $this->actingAs($user)->getJson(route('nudges'))->assertOk()->assertJsonPath('checkins.0.id', $session->id)->assertJsonPath('watching', true);

        $this->actingAs($user)->postJson(route('nudges.checkin', $session->id), ['pin' => $session->attendance_pin === '000000' ? '111111' : '000000'])->assertStatus(422)->assertJsonPath('ok', false);
        $this->actingAs($user)->postJson(route('nudges.checkin', $session->id), ['pin' => $session->attendance_pin])->assertOk()->assertJsonPath('ok', true);

        $this->actingAs($user)->getJson(route('nudges', ['poll' => 1]))->assertJsonPath('checkins', [])->assertJsonPath('watching', false);
    }

    public function test_no_pop_up_without_a_live_pin_but_the_page_keeps_watching(): void
    {
        [$user] = $this->sessionToday(pinLive: false);

        $this->actingAs($user)->getJson(route('nudges'))->assertJsonPath('checkins', [])->assertJsonPath('watching', true);
    }

    public function test_only_people_on_the_session_are_asked_and_can_check_in(): void
    {
        [, $session] = $this->sessionToday();
        $other = User::factory()->create();

        $this->actingAs($other)->getJson(route('nudges'))->assertJsonPath('checkins', [])->assertJsonPath('watching', false);
        $this->actingAs($other)->postJson(route('nudges.checkin', $session->id), ['pin' => $session->attendance_pin])->assertStatus(422);
    }

    public function test_an_admin_can_switch_the_check_in_pop_up_off(): void
    {
        [$user, $session] = $this->sessionToday();
        update_option('lms_settings', ['nudge_checkin_off' => 1]);

        $this->actingAs($user)->getJson(route('nudges'))->assertJsonPath('checkins', []);
        $this->actingAs($user)->postJson(route('nudges.checkin', $session->id), ['pin' => $session->attendance_pin])->assertNotFound();
    }

    public function test_guests_get_nothing(): void
    {
        $this->getJson(route('nudges'))->assertUnauthorized();
    }

    public function test_pending_items_list_survey_deadlines_and_can_be_switched_off(): void
    {
        $user = User::factory()->create();
        $session = TrainingSession::create(['title' => 'Safety day', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->subDays(3), 'survey_expiry' => now()->addDay()->toDateString()]);
        TrainingParticipant::create(['session_id' => $session->id, 'user_id' => $user->id]);

        $labels = collect($this->actingAs($user)->getJson(route('nudges'))->assertOk()->json('pending'))->pluck('label')->all();
        $this->assertCount(1, $labels);
        $this->assertStringContainsString('Safety day', $labels[0]);
        $this->actingAs($user)->getJson(route('nudges', ['poll' => 1]))->assertJsonPath('pending', []);   // polling never repeats the list

        $user->update_option('nudge_pending_off', '1');
        Cache::flush();
        $this->actingAs($user->fresh())->getJson(route('nudges'))->assertJsonPath('pending', []);

        $user->update_option('nudge_pending_off', '');
        update_option('lms_settings', ['nudge_pending_off' => 1]);
        $this->assertFalse(Nudges::pendingEnabled($user->fresh()));
    }

    public function test_the_pending_list_is_capped_with_a_count_of_the_rest(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $s = TrainingSession::create(['title' => "Session $i", 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->subDays(3), 'survey_expiry' => now()->addDays($i)->toDateString()]);
            TrainingParticipant::create(['session_id' => $s->id, 'user_id' => $user->id]);
        }

        $json = $this->actingAs($user)->getJson(route('nudges'))->json();
        $this->assertCount(3, $json['pending']);
        $this->assertSame(2, $json['more']);
    }

    public function test_the_pop_up_is_in_the_page_for_signed_in_people_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()->assertSee('x-data="nudges(', false);
    }

    public function test_profile_choice_turns_the_pending_pop_up_off(): void
    {
        $user = User::factory()->create();
        $payload = ['name' => $user->name];

        $this->actingAs($user)->post(route('profile_settings'), $payload)->assertRedirect();
        $this->assertSame('1', $user->fresh()->get_option('nudge_pending_off'));
        $this->actingAs($user)->post(route('profile_settings'), $payload + ['nudge_pending' => 1])->assertRedirect();
        $this->assertNull($user->fresh()->get_option('nudge_pending_off'));
    }

    public function test_squiz_is_off_until_switched_on_with_a_real_web_address(): void
    {
        $user = User::factory()->create();
        $this->assertNull(app(SquizWidget::class)->data($user));

        update_option('lms_settings', ['squiz_enabled' => 1, 'squiz_url' => 'javascript:alert(1)']);
        $this->assertFalse(Squiz::enabled());

        update_option('lms_settings', ['squiz_enabled' => 1, 'squiz_url' => 'https://squiz.example.com/play', 'squiz_label' => 'SQuiz Arena', 'squiz_label_bn' => 'স্কুইজ']);
        $this->assertSame('https://squiz.example.com/play', app(SquizWidget::class)->data($user)['url']);

        $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('SQuiz Arena', $html);
        $this->assertMatchesRegularExpression('#<a href="https://squiz\.example\.com/play"[^>]*target="_blank"[^>]*rel="noopener noreferrer"#', $html);

        app()->setLocale('bn');
        $this->assertSame('স্কুইজ', Squiz::label());
    }

    public function test_only_admins_can_save_the_squiz_address_and_it_must_be_a_web_link(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);
        $body = ['lms_settings' => ['__present' => 1, 'squiz_enabled' => 1, 'squiz_url' => 'ftp://nope']];

        $this->actingAs($admin)->post(route('save_settings'), $body)->assertSessionHasErrors('lms_settings.squiz_url');
        $body['lms_settings']['squiz_url'] = 'https://squiz.example.com';
        $this->actingAs($admin)->post(route('save_settings'), $body)->assertSessionHasNoErrors();
        $this->assertTrue(Squiz::enabled());

        $this->actingAs(User::factory()->create())->post(route('save_settings'), $body)->assertRedirect();
        $this->assertSame('https://squiz.example.com', Squiz::url());
    }
}
