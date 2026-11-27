<?php

namespace Tests\Feature;

use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingSurveyQuestion;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionBankScreensTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    public function test_questions_and_kpis_are_separate_lists_with_their_own_forms(): void
    {
        $lnd = $this->lnd();
        $kpi = TrainingKpi::create(['name' => 'Knowledge', 'description' => 'What was learned', 'weight' => 40]);
        $q = TrainingSurveyQuestion::create(['question' => 'Was the content clear?', 'kpi_id' => $kpi->id, 'audience' => 'manager', 'focus' => 'Leadership']);

        $this->actingAs($lnd)->get(route('sessions.questions'))->assertOk()->assertSee('Was the content clear?')->assertSee('Knowledge')->assertSee('Supervisor')->assertSee('Leadership')->assertSee('40%')->assertSee(route('sessions.questions.create'), false);
        $this->actingAs($lnd)->get(route('sessions.kpis'))->assertOk()->assertSee('What was learned')->assertSee('40%')->assertSee(route('sessions.kpis.create'), false);
        $this->actingAs($lnd)->get(route('sessions.questions.create'))->assertOk()->assertSee('Select KPI');
        $this->actingAs($lnd)->get(route('sessions.questions.edit', $q->id))->assertOk()->assertSee('Was the content clear?');
        $this->actingAs($lnd)->get(route('sessions.kpis.create'))->assertOk();
        $this->actingAs($lnd)->get(route('sessions.kpis.edit', $kpi->id))->assertOk()->assertSee('Knowledge');
    }

    public function test_saving_returns_to_the_list_with_a_message(): void
    {
        $lnd = $this->lnd();

        $this->actingAs($lnd)->post(route('sessions.kpis.store'), ['name' => 'Impact', 'weight' => 25.5])->assertRedirect(route('sessions.kpis'))->assertSessionHas('success');
        $kpi = TrainingKpi::where('name', 'Impact')->firstOrFail();
        $this->actingAs($lnd)->post(route('sessions.questions.store'), ['question' => 'Will you apply it?', 'kpi_id' => $kpi->id, 'audience' => 'participant', 'focus' => ''])->assertRedirect(route('sessions.questions'));
        $question = TrainingSurveyQuestion::where('question', 'Will you apply it?')->firstOrFail();

        $this->actingAs($lnd)->put(route('sessions.questions.update', $question->id), ['question' => 'Will you use it?', 'kpi_id' => $kpi->id, 'audience' => 'manager', 'focus' => 'Culture'])->assertRedirect(route('sessions.questions'));
        $this->assertSame('manager', $question->fresh()->audience);
        $this->actingAs($lnd)->put(route('sessions.kpis.update', $kpi->id), ['name' => 'Impact', 'weight' => 101])->assertSessionHasErrors('weight');
    }

    public function test_the_lists_are_searchable_and_closed_to_learners(): void
    {
        $lnd = $this->lnd();
        $kpi = TrainingKpi::create(['name' => 'Knowledge', 'weight' => 10]);
        TrainingSurveyQuestion::create(['question' => 'Alpha question', 'kpi_id' => $kpi->id, 'audience' => 'participant']);
        TrainingSurveyQuestion::create(['question' => 'Beta question', 'kpi_id' => $kpi->id, 'audience' => 'participant']);

        $this->actingAs($lnd)->get(route('sessions.questions', ['q' => 'alpha']))->assertSee('Alpha question')->assertDontSee('Beta question');
        $this->actingAs(User::factory()->create())->get(route('sessions.kpis'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('sessions.questions.create'))->assertForbidden();
    }
}
