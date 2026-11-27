<?php

namespace Tests\Feature;

use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionFormTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    /** @return array<string, mixed> */
    private function payload(array $over = []): array
    {
        $trainer = TrainingTrainer::first() ?? TrainingTrainer::create(['name' => 'Ms Trainer', 'type' => 'internal', 'institute' => 'Summit']);

        return $over + [
            'title' => 'Negotiation', 'batch_no' => '7', 'focus' => 'Leadership', 'mode' => 'offline', 'trainer_id' => $trainer->id,
            'survey_start' => '2027-02-10', 'survey_expiry' => '2027-02-20', 'manager_survey_start' => '2027-02-10', 'manager_survey_expiry' => '2027-02-25',
            'days' => [['date' => '2027-02-05', 'starts_at' => '11:00', 'ends_at' => '17:00']],
        ];
    }

    public function test_the_form_has_the_original_fields_and_helpers(): void
    {
        $lnd = $this->lnd();
        TrainingSession::create(['title' => 'Existing training', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()]);
        TrainingTrainer::create(['name' => 'Ms Trainer', 'type' => 'internal', 'institute' => 'Summit']);

        $this->actingAs($lnd)->get(route('sessions.create'))->assertOk()
            ->assertSee('Session information')->assertSee('Existing training')   // name suggestions
            ->assertSee('Select category')->assertSee('Select mode')->assertSee('Survey start date (trainee)')->assertSee('Survey expiry date (supervisor)')
            ->assertSee('Training date range')->assertSee('Daily schedule')->assertSee('Ms Trainer - Summit')->assertSee('Add new trainer')->assertSee('Create session')
            ->assertSee('vendor/flatpickr/flatpickr.min.js', false);
    }

    public function test_everything_the_original_required_is_required(): void
    {
        $lnd = $this->lnd();

        $this->actingAs($lnd)->post(route('sessions.store'), ['title' => 'Only a title', 'mode' => 'offline'])
            ->assertSessionHasErrors(['batch_no', 'focus', 'trainer_id', 'survey_start', 'survey_expiry', 'manager_survey_start', 'manager_survey_expiry', 'days']);
        $this->actingAs($lnd)->get(route('sessions.create'))->assertOk();
        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload(['days' => []]))->assertSessionHasErrors('days');
        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload(['survey_expiry' => '2027-02-01']))->assertSessionHasErrors('survey_expiry');
        $this->assertSame(0, TrainingSession::count());
    }

    public function test_the_same_title_and_batch_cannot_be_created_twice(): void
    {
        $lnd = $this->lnd();

        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload())->assertSessionHasErrors(['title' => 'A session with this title and batch number already exists. Enter a new title or change the batch number.']);
        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload(['batch_no' => '8']))->assertSessionHasNoErrors();   // another batch is fine
        $this->assertSame(2, TrainingSession::count());

        $first = TrainingSession::where('batch_no', '7')->firstOrFail();   // editing a session keeps its own title and batch
        $this->actingAs($lnd)->put(route('sessions.update', $first->id), $this->payload(['status' => 'published']))->assertSessionHasNoErrors();
    }

    public function test_the_edit_page_shows_the_saved_schedule_and_the_range(): void
    {
        $lnd = $this->lnd();
        $this->actingAs($lnd)->post(route('sessions.store'), $this->payload(['days' => [['date' => '2027-02-05', 'starts_at' => '09:30', 'ends_at' => '12:00'], ['date' => '2027-02-06', 'starts_at' => '10:00', 'ends_at' => '13:00']]]));
        $session = TrainingSession::firstOrFail();

        $this->actingAs($lnd)->get(route('sessions.edit', $session->id))->assertOk()->assertSee('Edit session information')->assertSee('Update session')
            ->assertSee('2027-02-05')->assertSee('09:30')->assertSee('2027-02-06')->assertSee('Select a start and end date. Days that stay');
    }

    public function test_a_trainer_can_be_added_from_the_form_and_internal_ones_need_an_email(): void
    {
        $lnd = $this->lnd();

        $this->actingAs($lnd)->postJson(route('sessions.trainers.store'), ['name' => 'New Person', 'type' => 'internal', 'status' => '1'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->actingAs($lnd)->postJson(route('sessions.trainers.store'), ['name' => 'New Person', 'type' => 'external', 'institute' => 'Acme', 'status' => '0'])
            ->assertOk()->assertJsonPath('trainer.name', 'New Person')->assertJsonPath('trainer.institute', 'Acme');
        $this->assertFalse((bool) TrainingTrainer::where('name', 'New Person')->value('active'));
    }
}
