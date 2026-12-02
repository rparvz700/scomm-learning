<?php

namespace Tests\Feature;

use App\Jobs\NotifyAnnouncementAudience;
use App\Mail\SessionAnnounced;
use App\Mail\SessionInterestDecided;
use App\Models\Company;
use App\Models\Department;
use App\Models\Training\SessionAnnouncement;
use App\Models\Training\SessionInterest;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Services\Home\Widgets\OpenSessionsWidget;
use App\Services\Training\AnnouncementService;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SessionAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
        Storage::fake('local');
        Mail::fake();
    }

    private function lnd(): User
    {
        $user = User::factory()->create(['email' => 'lnd-'.uniqid().'@example.com']);
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    private function makeSession(string $title = 'Negotiation', array $over = []): TrainingSession
    {
        return TrainingSession::create($over + ['title' => $title, 'batch_no' => '1', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()->addMonth(), 'ends_at' => now()->addMonth()->addDay()]);
    }

    /** An open announcement to everybody. */
    private function announce(TrainingSession $session, array $over = []): SessionAnnouncement
    {
        return SessionAnnouncement::create($over + ['session_id' => $session->id, 'closes_at' => now()->addDays(5), 'status' => 'open', 'audience_mode' => 'everyone', 'published_at' => now()]);
    }

    public function test_publishing_tells_the_audience_by_notice_and_email_with_the_attachment(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        $inDept = User::factory()->create(['department_id' => ($dept = Department::create(['name' => 'Finance']))->id]);
        $other = User::factory()->create();

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), [
            'action' => 'publish', 'audience_mode' => 'selected', 'department' => [$dept->id], 'closes_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'seats' => 2, 'message' => 'Please join.',
            'files' => [UploadedFile::fake()->create('agenda.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('sessions.interests', $session->id))->assertSessionHas('success');

        $announcement = SessionAnnouncement::firstOrFail();
        $this->assertSame('open', $announcement->status);
        $this->assertSame(1, $announcement->files()->count());
        Mail::assertQueued(SessionAnnounced::class, fn (SessionAnnounced $m) => $m->hasTo($inDept->email) && count($m->attachments()) === 1);
        Mail::assertNotQueued(SessionAnnounced::class, fn ($m) => $m->hasTo($other->email));
        $this->assertSame('session_announced', $inDept->notifications()->first()->data['kind']);
        $this->assertCount(0, $other->notifications);
    }

    public function test_the_whole_organisation_means_every_active_account(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        $active = User::factory()->create();
        $blocked = User::factory()->create(['active_status' => User::STATUS_BLOCKED]);

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), ['action' => 'publish', 'audience_mode' => 'everyone', 'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();

        Mail::assertQueued(SessionAnnounced::class, fn ($m) => $m->hasTo($active->email));
        Mail::assertNotQueued(SessionAnnounced::class, fn ($m) => $m->hasTo($blocked->email));
    }

    public function test_a_draft_tells_nobody_and_chosen_people_need_a_target(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        User::factory()->create();

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), ['action' => 'draft', 'audience_mode' => 'everyone', 'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertRedirect(route('sessions.announce', $session->id));
        $this->assertSame('draft', SessionAnnouncement::firstOrFail()->status);
        Mail::assertNothingQueued();

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), ['action' => 'publish', 'audience_mode' => 'selected', 'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('audience_mode');
        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), ['action' => 'publish', 'audience_mode' => 'everyone', 'closes_at' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('closes_at');
    }

    public function test_people_show_interest_only_while_open_and_only_if_it_reaches_them(): void
    {
        $session = $this->makeSession();
        $dept = Department::create(['name' => 'Sales']);
        $announcement = $this->announce($session, ['audience_mode' => 'selected']);
        $announcement->audiences()->create(['target_type' => 'department', 'target_id' => (string) $dept->id]);
        $mine = User::factory()->create(['department_id' => $dept->id]);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->post(route('sessions.interest.store', $session->id))->assertSessionHas('error');
        $this->actingAs($outsider)->get(route('sessions.announcement.show', $session->id))->assertNotFound();

        $this->actingAs($mine)->get(route('sessions.announcement.show', $session->id))->assertOk()->assertSee('Negotiation')->assertSee(__('ui.ann.im_interested'));
        $this->actingAs($mine)->post(route('sessions.interest.store', $session->id), ['note' => 'For my new role'])->assertSessionHas('success');
        $this->assertSame('interested', SessionInterest::where('user_id', $mine->id)->value('status'));
        $this->actingAs($mine)->post(route('sessions.interest.store', $session->id))->assertSessionHas('error');   // not twice

        $this->actingAs($mine)->delete(route('sessions.interest.withdraw', $session->id))->assertSessionHas('success');
        $this->assertSame('withdrawn', SessionInterest::where('user_id', $mine->id)->value('status'));

        $announcement->update(['closes_at' => now()->subMinute()]);   // the cutoff has passed
        $this->actingAs($mine)->post(route('sessions.interest.store', $session->id))->assertSessionHas('error');
        $this->actingAs($mine)->get(route('sessions.announcement.show', $session->id))->assertOk()->assertSee('Interest closed');
    }

    public function test_approving_adds_the_person_to_the_session_and_the_seat_limit_is_hard(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        $announcement = $this->announce($session, ['seats' => 1]);
        [$first, $second] = [User::factory()->create(), User::factory()->create()];
        $this->actingAs($first)->post(route('sessions.interest.store', $session->id));
        $this->actingAs($second)->post(route('sessions.interest.store', $session->id));
        $ids = SessionInterest::orderBy('id')->pluck('id')->all();

        $this->actingAs($lnd)->post(route('sessions.interests.decide', $session->id), ['ids' => $ids, 'action' => 'approve', 'note' => 'Welcome'])->assertSessionHas('warning');

        $this->assertSame(['approved', 'interested'], SessionInterest::orderBy('id')->pluck('status')->all());
        $this->assertTrue(TrainingParticipant::where('session_id', $session->id)->where('user_id', $first->id)->exists());
        $this->assertFalse(TrainingParticipant::where('session_id', $session->id)->where('user_id', $second->id)->exists());
        $this->assertSame(0, $announcement->fresh()->seatsLeft());
        Mail::assertQueued(SessionInterestDecided::class, fn ($m) => $m->hasTo($first->email) && $m->kind === 'approved');

        // the second person can be put on the waiting list and sees why
        $this->actingAs($lnd)->post(route('sessions.interests.decide', $session->id), ['ids' => [$ids[1]], 'action' => 'waitlist', 'note' => 'Next batch'])->assertSessionHas('success');
        $this->actingAs($second)->get(route('sessions.announcement.show', $session->id))->assertSee('On the waiting list')->assertSee('Next batch');
        $this->assertSame('interest_waitlisted', $second->notifications()->first()->data['kind']);
    }

    public function test_declining_needs_no_seat_and_an_approved_person_can_be_moved_back(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        $this->announce($session);
        $person = User::factory()->create();
        $this->actingAs($person)->post(route('sessions.interest.store', $session->id));
        $id = SessionInterest::firstOrFail()->id;

        $this->actingAs($lnd)->post(route('sessions.interests.decide', $session->id), ['ids' => [$id], 'action' => 'approve']);
        $this->assertTrue(TrainingParticipant::where('user_id', $person->id)->exists());
        $this->actingAs($lnd)->post(route('sessions.interests.decide', $session->id), ['ids' => [$id], 'action' => 'decline', 'note' => 'Sorry']);

        $this->assertFalse(TrainingParticipant::where('user_id', $person->id)->exists());
        $this->assertSame('declined', SessionInterest::firstOrFail()->status);
    }

    public function test_l_and_d_can_add_people_after_the_cutoff_and_fill_a_later_batch_from_the_waiting_pool(): void
    {
        $lnd = $this->lnd();
        $first = $this->makeSession('Negotiation', ['batch_no' => '1']);
        $firstAnnouncement = $this->announce($first);
        $waiting = User::factory()->create();
        SessionInterest::create(['announcement_id' => $firstAnnouncement->id, 'session_id' => $first->id, 'user_id' => $waiting->id, 'status' => 'waitlisted']);

        $second = $this->makeSession('negotiation ', ['batch_no' => '2']);   // same training, written slightly differently
        $secondAnnouncement = $this->announce($second, ['closes_at' => now()->subDay()]);   // the cutoff is already over
        $late = User::factory()->create();

        $this->actingAs($lnd)->post(route('sessions.interests.add', $second->id), ['people' => $late->email, 'status' => 'waitlisted'])->assertSessionHas('success');
        $this->assertSame('waitlisted', SessionInterest::where('announcement_id', $secondAnnouncement->id)->where('user_id', $late->id)->value('status'));

        $this->actingAs($lnd)->get(route('sessions.interests', $second->id))->assertOk()->assertSee($waiting->email)->assertSee($late->email);
        $poolId = SessionInterest::where('announcement_id', $firstAnnouncement->id)->value('id');
        $this->actingAs($lnd)->post(route('sessions.interests.pool', $second->id), ['ids' => [$poolId], 'status' => 'approved'])->assertSessionHas('success');

        $this->assertTrue(TrainingParticipant::where('session_id', $second->id)->where('user_id', $waiting->id)->exists());
        $this->assertSame('pool', SessionInterest::where('announcement_id', $secondAnnouncement->id)->where('user_id', $waiting->id)->value('source'));
    }

    public function test_home_shows_open_announcements_and_the_files_are_only_for_people_it_reaches(): void
    {
        $session = $this->makeSession('Leadership day');
        $announcement = $this->announce($session);
        $path = Storage::disk('local')->putFileAs('announcements/'.$announcement->id, UploadedFile::fake()->create('agenda.pdf', 20), 'a.pdf');
        $file = $announcement->files()->create(['name' => 'agenda.pdf', 'path' => $path, 'size' => 20480, 'mime' => 'application/pdf']);
        $person = User::factory()->create();

        $this->assertNotNull(app(OpenSessionsWidget::class)->data($person));
        $this->actingAs($person)->get(route('home'))->assertOk()->assertSee('Leadership day')->assertSee('Open for you');
        $this->actingAs($person)->get(route('sessions.announcement.file', [$session->id, $file->id]))->assertOk()->assertDownload('agenda.pdf');

        $announcement->update(['audience_mode' => 'selected']);   // now nobody is chosen
        $this->assertNull(app(OpenSessionsWidget::class)->data($person));
        $this->actingAs($person)->get(route('sessions.announcement.file', [$session->id, $file->id]))->assertNotFound();
    }

    public function test_a_manager_sees_the_confirmed_sessions_of_the_team_only(): void
    {
        $manager = User::factory()->create();
        $member = User::factory()->create(['manager_id' => $manager->id]);
        $stranger = User::factory()->create();
        $mine = $this->makeSession('Team workshop');
        $theirs = $this->makeSession('Other workshop');
        TrainingParticipant::create(['session_id' => $mine->id, 'user_id' => $member->id]);
        TrainingParticipant::create(['session_id' => $theirs->id, 'user_id' => $stranger->id]);

        $month = now()->addMonth()->format('Y-m');
        $this->actingAs($manager)->get(route('sessions.team', ['month' => $month]))->assertOk()->assertSee('Team workshop')->assertSee($member->name)->assertDontSee('Other workshop');
        $this->actingAs($stranger)->get(route('sessions.team'))->assertOk()->assertSee('No one reports to you');

        // the 12 month view: every month, the session's days marked, the team member named in the tooltip, strangers left out
        $year = $mine->starts_at->year;
        $page = $this->actingAs($manager)->get(route('sessions.team', ['view' => 'year', 'year' => $year]))->assertOk();
        $page->assertSee('January')->assertSee('December')->assertSee('Team workshop — '.$member->name, false)->assertDontSee('Other workshop');
        $this->actingAs($manager)->get(route('sessions.team', ['view' => 'year', 'year' => $year + 5]))->assertOk()->assertSee('No team sessions in '.($year + 5));
    }

    public function test_the_interest_list_of_an_unannounced_session_explains_the_redirect(): void
    {
        $lnd = $this->lnd();
        $fresh = $this->makeSession('Not announced');

        $this->actingAs($lnd)->get(route('sessions.interests', $fresh->id))->assertRedirect(route('sessions.announce', $fresh->id))->assertSessionHas('info', __('ui.ann.no_interest_yet'));
        $this->followingRedirects()->get(route('sessions.interests', $fresh->id))->assertSee(__('ui.ann.no_interest_yet'));
    }

    public function test_the_publish_button_asks_for_confirmation_with_a_working_script(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession('Confirm me');

        // a Blade directive written inside a component tag is not compiled: it would reach the browser as text and break the confirmation
        $this->actingAs($lnd)->get(route('sessions.announce', $session->id))->assertOk()
            ->assertDontSee('@js(', false)->assertSee('return confirm(', false)->assertSee(__('ui.ann.publish_confirm'));
    }

    public function test_publishing_hands_the_notices_to_the_queue_instead_of_doing_them_in_the_request(): void
    {
        Queue::fake();
        $lnd = $this->lnd();
        $session = $this->makeSession('Big audience');
        User::factory()->count(3)->create();
        $announcement = $this->announce($session, ['status' => 'draft']);

        $told = app(AnnouncementService::class)->publish($announcement);

        $this->assertGreaterThanOrEqual(3, $told);   // the button reports how many people it reaches
        Queue::assertPushed(NotifyAnnouncementAudience::class, fn ($job) => $job->announcementId === $announcement->id);
        $this->assertSame(0, DB::table('notifications')->count());   // nothing was sent inside the request

        // the job itself does the telling
        (new NotifyAnnouncementAudience($announcement->id))->handle(app(AnnouncementService::class));
        $this->assertGreaterThanOrEqual(3, DB::table('notifications')->count());
    }

    public function test_the_cutoff_cannot_be_after_the_session_starts(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession('Soon', ['starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)]);
        $base = ['audience_mode' => 'everyone', 'action' => 'publish'];

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $base + ['closes_at' => now()->addDays(5)->format('Y-m-d\TH:i')])->assertSessionHasErrors('closes_at');
        $this->post(route('sessions.announce.save', $session->id), $base + ['closes_at' => now()->addDays(2)->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
    }

    public function test_only_l_and_d_can_announce_or_decide(): void
    {
        $session = $this->makeSession();
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('sessions.announce', $session->id))->assertForbidden();
        $this->actingAs($learner)->post(route('sessions.announce.save', $session->id), ['action' => 'publish'])->assertForbidden();
        $this->actingAs($learner)->get(route('sessions.interests', $session->id))->assertForbidden();
    }

    public function test_the_company_names_come_from_the_form_lists(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        $company = Company::firstOrCreate(['slug' => 'acme'], ['name' => 'Acme Ltd']);

        $this->actingAs($lnd)->get(route('sessions.announce', $session->id))->assertOk()->assertSee($company->name)->assertSee('Whole organisation');
        $this->actingAs($lnd)->getJson(route('sessions.announce.reach', ['audience_mode' => 'selected', 'company' => [$company->slug]]))->assertOk()->assertJsonStructure(['count']);
    }

    public function test_the_announcement_reads_like_a_letter_from_the_existing_fields(): void
    {
        $trainer = TrainingTrainer::create(['name' => 'Dr. Shoshi', 'type' => 'external', 'institute' => 'Medix Clinic']);
        $session = $this->makeSession('Heart Health at the Workplace', [
            'trainer_id' => $trainer->id, 'location' => 'Synergy, 17th Floor', 'description' => 'An informative health session.',
            'outline' => "• Understanding Heart Health\n- Warning signs\nPrevention", 'summary' => "- Self-nomination is required.\n- 40% will join physically.",
        ]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => '2026-09-10', 'starts_at' => '11:30:00', 'ends_at' => '12:30:00']);
        $announcement = $this->announce($session, ['message' => 'We are pleased to announce a session.', 'seats' => 40]);
        $png = Storage::disk('local')->putFileAs('announcements/'.$announcement->id, UploadedFile::fake()->image('poster.png', 600, 400), 'p.png');
        $image = $announcement->files()->create(['name' => 'poster.png', 'path' => $png, 'size' => 2048, 'mime' => 'image/png']);
        $pdfPath = Storage::disk('local')->putFileAs('announcements/'.$announcement->id, UploadedFile::fake()->create('agenda.pdf', 20), 'a.pdf');
        $announcement->files()->create(['name' => 'agenda.pdf', 'path' => $pdfPath, 'size' => 2048, 'mime' => 'application/pdf']);
        $person = User::factory()->create();

        $html = $this->actingAs($person)->get(route('sessions.announcement.show', $session->id))->assertOk()
            ->assertSeeInOrder(['Dear All,', 'We are pleased to announce a session.', 'Event Details', 'Speaker:', 'Dr. Shoshi, Medix Clinic', 'Venue:', 'Synergy, 17th Floor', 'Date:', 'Thursday', 'Time:', '11:30 AM', '12:30 PM', 'Show your interest by:', 'Key Discussion Areas', 'Understanding Heart Health', 'Warning signs', 'Prevention', 'Important Notes', 'Self-nomination is required.', 'Kindly show your interest by'])
            ->getContent();

        $this->assertStringContainsString('<img src="'.route('sessions.announcement.file', [$session->id, $image->id]).'"', $html);   // the picture is in the page ...
        $this->assertStringNotContainsString('>poster.png</a>', $html);                                                                // ... not offered as an attachment
        $this->assertStringContainsString('agenda.pdf', $html);                                                                       // other files stay downloads
        $this->assertStringNotContainsString('• Understanding', $html);                                                               // list marks typed by L&D are not doubled
    }

    public function test_a_picture_is_served_inline_and_a_document_downloads(): void
    {
        $session = $this->makeSession();
        $announcement = $this->announce($session);
        $png = Storage::disk('local')->putFileAs('announcements/'.$announcement->id, UploadedFile::fake()->image('poster.png'), 'p.png');
        $image = $announcement->files()->create(['name' => 'poster.png', 'path' => $png, 'size' => 100, 'mime' => 'image/png']);
        $person = User::factory()->create();

        $inline = $this->actingAs($person)->get(route('sessions.announcement.file', [$session->id, $image->id]))->assertOk();
        $this->assertStringContainsString('inline', (string) $inline->headers->get('Content-Disposition'));
        $inline->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($person)->get(route('sessions.announcement.file', [$session->id, $image->id, 'download' => 1]))->assertDownload('poster.png');
    }

    public function test_a_missing_attachment_file_does_not_break_the_page_the_form_or_the_email(): void
    {
        $session = $this->makeSession();
        $announcement = $this->announce($session);
        $announcement->files()->create(['name' => 'gone.png', 'path' => 'announcements/'.$announcement->id.'/gone.png', 'size' => 100, 'mime' => 'image/png']);
        $person = User::factory()->create();

        $this->actingAs($person)->get(route('sessions.announcement.show', $session->id))->assertOk()->assertDontSee('gone.png');
        $file = $announcement->files()->firstOrFail();
        $this->actingAs($person)->get(route('sessions.announcement.file', [$session->id, $file->id]))->assertNotFound();
        $this->actingAs($this->lnd())->get(route('sessions.announce', $session->id))->assertOk()->assertSee('File missing');
        $this->assertCount(0, (new SessionAnnounced('X', $announcement->load('session', 'files')))->attachments());
    }

    public function test_cards_use_the_attached_picture_or_a_common_placeholder_and_show_session_details(): void
    {
        $trainer = TrainingTrainer::create(['name' => 'Dr. Shoshi', 'type' => 'external', 'institute' => 'Medix Clinic']);
        $withPicture = $this->makeSession('Heart Health', ['trainer_id' => $trainer->id, 'location' => 'Synergy, 17th Floor', 'description' => 'An informative health session for everyone.', 'focus' => 'Health']);
        TrainingSessionDay::create(['session_id' => $withPicture->id, 'date' => now()->addMonth()->toDateString(), 'starts_at' => '11:30:00', 'ends_at' => '12:30:00']);
        $announcement = $this->announce($withPicture);
        $path = Storage::disk('local')->putFileAs('announcements/'.$announcement->id, UploadedFile::fake()->image('cover.png', 600, 300), 'c.png');
        $cover = $announcement->files()->create(['name' => 'cover.png', 'path' => $path, 'size' => 100, 'mime' => 'image/png']);
        $plain = $this->makeSession('Plain session');
        $this->announce($plain);
        $person = User::factory()->create();

        $html = $this->actingAs($person)->get(route('sessions.open'))->assertOk()
            ->assertSee('Dr. Shoshi')->assertSee('Medix Clinic')->assertSee('Synergy, 17th Floor')->assertSee('11:30 AM')->assertSee('An informative health session')->getContent();

        $this->assertStringContainsString('src="'.route('sessions.announcement.file', [$withPicture->id, $cover->id]).'"', $html);   // the attached picture is the cover
        $this->assertSame(1, substr_count($html, '<img src="'.url('/sessions')));                                                     // only that card has a picture ...
        $this->assertStringContainsString('from-navy-800 to-blue-700', $html);                                                        // ... the other gets the placeholder
    }

    public function test_the_interest_button_is_on_the_details_page_only(): void
    {
        $session = $this->makeSession('Details only');
        $this->announce($session);
        $person = User::factory()->create();

        foreach ([route('home'), route('sessions.open')] as $url) {
            $this->actingAs($person)->get($url)->assertOk()->assertSee('Details only')->assertSee('View details')->assertDontSee(route('sessions.interest.store', $session->id), false);
        }
        $this->actingAs($person)->get(route('sessions.announcement.show', $session->id))->assertOk()->assertSee(route('sessions.interest.store', $session->id), false);

        $this->actingAs($person)->post(route('sessions.interest.store', $session->id));
        $this->actingAs($person)->get(route('sessions.open'))->assertSee('Interested')->assertDontSee(route('sessions.interest.store', $session->id), false);   // the card only reports where you stand
    }
}
