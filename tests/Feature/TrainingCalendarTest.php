<?php

namespace Tests\Feature;

use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Services\Training\ClashFinder;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function lnd(): User
    {
        Access::seed();
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user;
    }

    private function make(string $title, string $date, array $attributes = [], string $from = '09:00:00', string $to = '12:00:00'): TrainingSession
    {
        $session = TrainingSession::create($attributes + ['title' => $title, 'mode' => 'offline', 'status' => 'published', 'starts_at' => $date.' '.$from, 'ends_at' => $date.' '.$to]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => $date, 'starts_at' => $from, 'ends_at' => $to]);

        return $session;
    }

    public function test_the_calendar_shows_the_sessions_of_the_month_and_follows_visibility(): void
    {
        $lnd = $this->lnd();
        $learner = User::factory()->create();
        $mine = $this->make('My June session', '2027-06-10');
        $this->make('Other June session', '2027-06-12');
        $this->make('July session', '2027-07-20');
        $this->make('Hidden draft', '2027-06-14', ['status' => 'draft']);
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $learner->id]);

        $this->actingAs($learner)->get(route('sessions.calendar', ['month' => '2027-06']))->assertOk()
            ->assertSee('June 2027')->assertSee('My June session')->assertDontSee('Other June session')->assertDontSee('July session');

        $this->actingAs($lnd)->get(route('sessions.calendar', ['month' => '2027-06']))->assertOk()
            ->assertSee('My June session')->assertSee('Other June session')->assertSee('Hidden draft')->assertDontSee('July session');
        $this->actingAs($lnd)->get(route('sessions.calendar', ['month' => '2027-07']))->assertSee('July session')->assertDontSee('My June session');
    }

    public function test_a_bad_month_falls_back_to_the_current_one_and_sessions_without_days_still_show(): void
    {
        $lnd = $this->lnd();
        TrainingSession::create(['title' => 'No day rows', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->startOfMonth()->addDays(3)->setTime(10, 0), 'ends_at' => now()->startOfMonth()->addDays(4)->setTime(16, 0)]);

        $this->actingAs($lnd)->get(route('sessions.calendar', ['month' => 'nonsense']))->assertOk()->assertSee(now()->translatedFormat('F Y'))->assertSee('No day rows');
    }

    public function test_the_session_list_links_to_the_calendar_and_managers_see_drafts(): void
    {
        $lnd = $this->lnd();
        $this->make('Draft session', now()->addDays(5)->toDateString(), ['status' => 'draft']);

        $this->actingAs($lnd)->get(route('sessions.index'))->assertOk()->assertSee(route('sessions.calendar'), false)->assertSee('Draft session');
    }

    public function test_trainer_and_place_clashes_are_found_but_other_cases_are_not(): void
    {
        $trainer = TrainingTrainer::create(['name' => 'T', 'type' => 'internal']);
        $a = $this->make('A', '2027-03-01', ['trainer_id' => $trainer->id, 'location' => 'Room 1']);
        $this->make('B overlap', '2027-03-01', ['trainer_id' => $trainer->id, 'location' => 'room 1 '], '11:00:00', '14:00:00');
        $this->make('C later same day', '2027-03-01', ['trainer_id' => $trainer->id, 'location' => 'Room 9'], '13:00:00', '15:00:00');
        $this->make('D cancelled', '2027-03-01', ['trainer_id' => $trainer->id, 'status' => 'cancelled']);
        $this->make('E other date', '2027-03-02', ['trainer_id' => $trainer->id, 'location' => 'Room 1']);
        $this->make('F online', '2027-03-01', ['mode' => 'online', 'location' => 'Room 1']);

        $found = collect(app(ClashFinder::class)->find($a))->map(fn ($c) => $c['kind'].':'.$c['session']->title)->sort()->values()->all();

        $this->assertSame(['location:B overlap', 'trainer:B overlap'], $found);
    }

    public function test_saving_a_session_warns_about_a_clash(): void
    {
        $lnd = $this->lnd();
        $trainer = TrainingTrainer::create(['name' => 'T', 'type' => 'internal']);
        $this->make('Existing', '2027-04-05', ['trainer_id' => $trainer->id]);

        $this->actingAs($lnd)->post(route('sessions.store'), [
            'title' => 'New one', 'mode' => 'offline', 'trainer_id' => $trainer->id, 'batch_no' => 'B1', 'focus' => 'Competence', 'survey_start' => '2027-01-10', 'survey_expiry' => '2027-01-20', 'manager_survey_start' => '2027-01-10', 'manager_survey_expiry' => '2027-01-25', 'days' => [['date' => '2027-04-05', 'starts_at' => '10:00', 'ends_at' => '11:00']],
        ])->assertSessionHas('warning', fn ($w) => str_contains($w, 'Existing'));

        $new = TrainingSession::where('title', 'New one')->first();
        $this->actingAs($lnd)->get(route('sessions.edit', $new->id))->assertSee('Heads up')->assertSee('Existing');
    }

    public function test_bulk_actions_change_status_and_duplicate_without_people(): void
    {
        $lnd = $this->lnd();
        $one = $this->make('One', '2027-05-03', ['focus' => 'Culture', 'survey_start' => '2027-05-04']);
        $two = $this->make('Two', '2027-05-04');
        $person = User::factory()->create();
        TrainingParticipant::create(['session_id' => $one->id, 'user_id' => $person->id]);

        $this->actingAs($lnd)->post(route('sessions.bulk'), ['ids' => [$one->id, $two->id], 'action' => 'cancel'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(['cancelled', 'cancelled'], TrainingSession::whereIn('id', [$one->id, $two->id])->pluck('status')->all());
        $this->assertSame('archived', $one->item()->status);

        $this->actingAs($lnd)->post(route('sessions.bulk'), ['ids' => [$one->id], 'action' => 'draft']);
        $this->assertSame('draft', $one->fresh()->status);
        $this->actingAs($lnd)->post(route('sessions.bulk'), ['ids' => [$one->id], 'action' => 'publish']);
        $this->assertSame('published', $one->fresh()->status);

        $this->actingAs($lnd)->post(route('sessions.bulk'), ['ids' => [$one->id], 'action' => 'duplicate', 'shift' => 14]);
        $copy = TrainingSession::where('title', 'One (copy)')->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame('Culture', $copy->focus);
        $this->assertSame('2027-05-17', $copy->days()->first()->date->toDateString());
        $this->assertSame('2027-05-18', $copy->survey_start->toDateString());
        $this->assertSame(0, $copy->participants()->count());
        $this->assertSame(1, $one->participants()->count());
    }

    public function test_bulk_actions_need_permission_and_a_selection(): void
    {
        $lnd = $this->lnd();
        $learner = User::factory()->create();
        $session = $this->make('One', '2027-05-03');

        $this->actingAs($learner)->post(route('sessions.bulk'), ['ids' => [$session->id], 'action' => 'cancel'])->assertForbidden();
        $this->assertSame('published', $session->fresh()->status);
        $this->actingAs($lnd)->post(route('sessions.bulk'), ['action' => 'cancel'])->assertSessionHasErrors('ids');
    }

    public function test_the_calendar_grid_has_seven_day_names_and_complete_weeks(): void
    {
        $lnd = $this->lnd();
        $this->make('Any session', '2027-06-10');

        foreach (['2027-06', '2027-02', '2026-11', '2027-08'] as $month) {   // months that start and end on different weekdays
            $html = $this->actingAs($lnd)->get(route('sessions.calendar', ['month' => $month]))->assertOk()->getContent();
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xp = new \DOMXPath($doc);

            $header = $xp->query('//div[contains(@class, "bg-surface-alt") and contains(@class, "grid-cols-7") and contains(@class, "uppercase")]')->item(0);
            $this->assertNotNull($header, "{$month}: no header row");
            $this->assertSame(7, $xp->query('./div', $header)->length, "{$month}: the header must name seven days");
            $this->assertSame('Sun', trim($xp->query('./div', $header)->item(0)->textContent));

            $weeks = $xp->query('//div[contains(@class, "divide-x") and contains(@class, "grid-cols-7")]');
            $this->assertGreaterThanOrEqual(4, $weeks->length);
            foreach ($weeks as $week) {
                $this->assertSame(7, $xp->query('./div', $week)->length, "{$month}: every week row needs seven days");
            }
        }
    }

    private function dom(string $html): \DOMXPath
    {
        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($doc);
    }

    public function test_the_quarter_view_shows_three_months_with_their_sessions(): void
    {
        $lnd = $this->lnd();
        $this->make('April talk', '2027-04-07');
        $this->make('May talk', '2027-05-12');
        $this->make('May talk two', '2027-05-12');
        $this->make('July talk', '2027-07-01');

        $html = $this->actingAs($lnd)->get(route('sessions.calendar', ['view' => 'quarter', 'month' => '2027-05']))->assertOk()->getContent();
        $xp = $this->dom($html);

        $this->assertSame(3, $xp->query('//section[@aria-label="April 2027" or @aria-label="May 2027" or @aria-label="June 2027"]')->length);
        $this->assertStringContainsString('Q2 2027', $html);
        $this->assertStringContainsString('April talk', $html);
        $this->assertStringContainsString('May talk two', $html);
        $this->assertStringNotContainsString('July talk', $html);
        $this->assertSame('2', $xp->query('//a[@data-date="2027-05-12"]')->item(0)->getAttribute('data-count'));   // two sessions that day
        $this->assertSame('1', $xp->query('//a[@data-date="2027-04-07"]')->item(0)->getAttribute('data-count'));

        $next = $xp->query('//a[@aria-label="Next quarter"]')->item(0)->getAttribute('href');
        $prev = $xp->query('//a[@aria-label="Previous quarter"]')->item(0)->getAttribute('href');
        $this->assertStringContainsString('view=quarter', $next);
        $this->assertStringContainsString('month=2027-07', $next);
        $this->assertStringContainsString('month=2027-01', $prev);
    }

    public function test_the_year_view_shows_twelve_months_and_marks_the_days(): void
    {
        $lnd = $this->lnd();
        $this->make('January talk', '2027-01-15');
        $this->make('December talk', '2027-12-20');
        $this->make('Next year talk', '2028-01-05');

        $html = $this->actingAs($lnd)->get(route('sessions.calendar', ['view' => 'year', 'month' => '2027-08']))->assertOk()->getContent();
        $xp = $this->dom($html);

        $this->assertSame(12, $xp->query('//section[contains(@aria-label, " 2027")]')->length);
        $this->assertNotNull($xp->query('//a[@data-date="2027-01-15"]')->item(0));
        $this->assertNotNull($xp->query('//a[@data-date="2027-12-20"]')->item(0));
        $this->assertSame(0, $xp->query('//a[@data-date="2028-01-05"]')->length);
        $this->assertStringContainsString('<h2', $html);
        $this->assertSame('2027', trim($xp->query('//h2[@aria-live="polite"]')->item(0)->textContent));
        $this->assertStringContainsString('month=2028-01', $xp->query('//a[@aria-label="Next year"]')->item(0)->getAttribute('href'));
        $this->assertStringContainsString('month=2026-01', $xp->query('//a[@aria-label="Previous year"]')->item(0)->getAttribute('href'));

        // a marked day leads to its month view
        $this->assertStringContainsString('view=month', $xp->query('//a[@data-date="2027-01-15"]')->item(0)->getAttribute('href'));
    }

    public function test_quarter_and_year_views_follow_visibility_and_fall_back_on_a_bad_view(): void
    {
        $learner = User::factory()->create();
        $mine = $this->make('My own', '2027-02-03');
        $this->make('Somebody elses', '2027-02-04');
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $learner->id]);

        foreach (['quarter', 'year'] as $view) {
            $xp = $this->dom($this->actingAs($learner)->get(route('sessions.calendar', ['view' => $view, 'month' => '2027-02']))->assertOk()->getContent());
            $this->assertNotNull($xp->query('//a[@data-date="2027-02-03"]')->item(0), "{$view}: own session is marked");
            $this->assertSame(0, $xp->query('//a[@data-date="2027-02-04"]')->length, "{$view}: other people's sessions stay hidden");
        }

        $html = $this->actingAs($learner)->get(route('sessions.calendar', ['view' => 'decade', 'month' => '2027-02']))->assertOk()->getContent();
        $this->assertStringContainsString('February 2027', $html);   // the month view
        $this->assertSame(0, $this->dom($html)->query('//section[@aria-label="March 2027"]')->length);
    }

    public function test_the_scale_switch_keeps_the_month_you_are_looking_at(): void
    {
        $lnd = $this->lnd();

        $xp = $this->dom($this->actingAs($lnd)->get(route('sessions.calendar', ['view' => 'month', 'month' => '2027-09']))->assertOk()->getContent());
        $links = collect(['Quarter', 'Year'])->map(fn ($label) => $xp->query('//a[normalize-space(text())="'.$label.'"]')->item(0)->getAttribute('href'));

        $this->assertStringContainsString('view=quarter', $links[0]);
        $this->assertStringContainsString('view=year', $links[1]);
        $this->assertStringContainsString('month=2027-09', $links[0].$links[1]);
    }

    public function test_a_marked_day_has_a_detail_panel_listing_every_session_of_that_day(): void
    {
        $lnd = $this->lnd();
        $one = $this->make('Morning workshop', '2027-03-09', ['location' => 'Room 4', 'trainer_name' => 'Ms Trainer', 'focus' => 'Leadership'], '09:00:00', '11:30:00');
        $two = $this->make('Afternoon clinic', '2027-03-09', ['mode' => 'online', 'location' => 'https://meet.example/abc'], '14:00:00', '15:00:00');

        foreach (['year', 'quarter'] as $view) {
            $xp = $this->dom($this->actingAs($lnd)->get(route('sessions.calendar', ['view' => $view, 'month' => '2027-03']))->assertOk()->getContent());
            $tip = $xp->query('//*[@id="tip-2027-03-09"]')->item(0);
            $this->assertNotNull($tip, "{$view}: the day has a panel");
            $text = preg_replace('/\s+/', ' ', $tip->textContent);

            $this->assertStringContainsString('Tuesday, 9 March 2027', $text);
            foreach (['Morning workshop', '09:00–11:30', 'Room 4', 'Ms Trainer', 'Leadership', 'Afternoon clinic', '14:00–15:00', 'Online', 'https://meet.example/abc'] as $needle) {
                $this->assertStringContainsString($needle, $text, "{$view}: panel shows {$needle}");
            }
            $this->assertSame(2, $xp->query('.//a[contains(@href, "/sessions/")]', $tip)->length);   // both sessions link to their page
            $this->assertSame('tooltip', $tip->getAttribute('role'));
            // the day is described by its panel, and it is not the browser's own title tooltip
            $day = $xp->query('//a[@data-date="2027-03-09"]')->item(0);
            $this->assertSame('tip-2027-03-09', $day->getAttribute('aria-describedby'));
            $this->assertSame('', $day->getAttribute('title'));
        }
        $this->assertNotNull($one);
        $this->assertNotNull($two);
    }

    public function test_extra_sessions_expand_in_place_in_the_month_and_quarter_views(): void
    {
        $lnd = $this->lnd();
        foreach (range(1, 5) as $i) {
            $this->make("Same day {$i}", '2027-03-09');
        }
        foreach (range(1, 12) as $i) {
            $this->make("Filler {$i}", '2027-03-'.str_pad((string) (10 + $i), 2, '0', STR_PAD_LEFT));
        }

        // month: three chips are shown, two more sit in the collapsible area of the same cell, with a toggle
        $xp = $this->dom($this->actingAs($lnd)->get(route('sessions.calendar', ['view' => 'month', 'month' => '2027-03']))->assertOk()->getContent());
        $toggle = $xp->query('//button[contains(., "+2 more")]')->item(0);
        $this->assertNotNull($toggle, 'the cell has a "+2 more" button');
        $cell = $toggle->parentNode;
        $this->assertSame(5, $xp->query('.//a[contains(@href, "/sessions/")]', $cell)->length, 'all five are in the same cell');
        $this->assertSame(1, $xp->query('.//div[@*[name()=":aria-hidden"]]', $cell)->length);
        $this->assertStringContainsString('Show less', $toggle->textContent);

        // quarter: the first eight are listed, the rest open inside the same box
        $q = $this->dom($this->actingAs($lnd)->get(route('sessions.calendar', ['view' => 'quarter', 'month' => '2027-03']))->assertOk()->getContent());
        $button = $q->query('//button[contains(., "more")]')->item(0);
        $this->assertNotNull($button);
        $box = $button->parentNode;
        $this->assertSame(17, $q->query('.//a[contains(@href, "/sessions/")]', $box)->length);   // 8 shown + 9 in the collapsed area
        $this->assertStringContainsString('+9 more', $button->textContent);
    }
}
