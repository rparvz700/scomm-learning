<?php

namespace Tests\Feature;

use App\Mail\SessionAnnounced;
use App\Models\Training\SessionAnnouncement;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use App\Services\Training\AnnouncementLetter;
use App\Support\Access;
use App\Support\LightText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementLetterTest extends TestCase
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
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    private function makeSession(array $over = []): TrainingSession
    {
        $session = TrainingSession::create($over + ['title' => 'Heart Health', 'batch_no' => '1', 'mode' => 'offline', 'status' => 'published', 'location' => 'Synergy', 'starts_at' => now()->addMonth(), 'ends_at' => now()->addMonth()]);
        TrainingSessionDay::create(['session_id' => $session->id, 'date' => now()->addMonth()->toDateString(), 'starts_at' => '11:30:00', 'ends_at' => '12:30:00']);

        return $session;
    }

    /** @return array<string, mixed> */
    private function payload(array $over = []): array
    {
        return $over + ['action' => 'draft', 'audience_mode' => 'everyone', 'closes_at' => now()->addDays(5)->format('Y-m-d\TH:i')];
    }

    public function test_light_text_keeps_a_little_formatting_and_nothing_else(): void
    {
        $html = (string) LightText::html("Hello **bold** and *soft*\n[site](https://example.com) <script>alert(1)</script> [bad](javascript:alert(1))");

        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('<em>soft</em>', $html);
        $this->assertStringContainsString('<a href="https://example.com" target="_blank" rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('<br>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertSame('Hello bold and soft site', LightText::plain('Hello **bold** and *soft* [site](https://example.com)'));
    }

    public function test_the_form_saves_the_letter_lists_speakers_and_cover(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();
        [$first, $second] = [TrainingTrainer::create(['name' => 'Dr. A', 'type' => 'external', 'designation' => 'Cardiologist']), TrainingTrainer::create(['name' => 'Dr. B', 'type' => 'external'])];

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload([
            'greeting' => 'Dear Colleagues,', 'intro' => 'We are **pleased** to announce.', 'key_areas' => ['Risk factors', '', 'Warning signs'], 'notes' => ['Self-nomination is required.'],
            'nomination_url' => 'https://forms.example.com/x', 'nomination_label' => 'Nominate now', 'closing' => 'See you there.', 'signature' => 'L&D Team',
            'contact_name' => 'Rima', 'contact_email' => 'rima@example.com', 'contact_phone' => '0171', 'venue_note' => '17th floor', 'speakers' => [$second->id, $first->id],
            'files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
            'bn' => ['greeting' => 'প্রিয় সহকর্মীবৃন্দ,', 'key_areas' => ['ঝুঁকির কারণ']],
        ]))->assertSessionHasNoErrors();

        $a = SessionAnnouncement::firstOrFail();
        $this->assertSame(['Risk factors', 'Warning signs'], $a->key_areas);   // the empty row is dropped
        $this->assertSame('Dear Colleagues,', $a->greeting);
        $this->assertSame(['greeting' => 'প্রিয় সহকর্মীবৃন্দ,', 'key_areas' => ['ঝুঁকির কারণ']], $a->lang_bn);
        $this->assertSame([$second->id, $first->id], $session->fresh()->speakers->pluck('id')->all());   // in the order given

        $second_file = $a->files()->orderByDesc('id')->first();
        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload(['cover_file_id' => $second_file->id]));
        $this->assertSame($second_file->id, $a->fresh()->cover_file_id);
        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload(['cover_file_id' => 9999]));
        $this->assertNull($a->fresh()->cover_file_id);   // only the announcement's own pictures can be the cover
    }

    public function test_a_bad_nomination_link_or_contact_is_refused(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession();

        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload(['nomination_url' => 'javascript:alert(1)', 'contact_email' => 'nope']))->assertSessionHasErrors(['nomination_url', 'contact_email']);
        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload(['key_areas' => array_fill(0, 21, 'x')]))->assertSessionHasErrors('key_areas');
    }

    public function test_the_page_shows_the_letter_with_speakers_nomination_contact_and_closing(): void
    {
        $lnd = $this->lnd();
        $session = $this->makeSession(['description' => 'Old description']);
        $one = TrainingTrainer::create(['name' => 'Dr. A', 'type' => 'external', 'designation' => 'Cardiologist', 'institute' => 'Medix', 'bio' => 'Twenty years in practice.']);
        $two = TrainingTrainer::create(['name' => 'Dr. B', 'type' => 'external']);
        $this->actingAs($lnd)->post(route('sessions.announce.save', $session->id), $this->payload([
            'action' => 'publish', 'greeting' => 'Dear Colleagues,', 'intro' => 'We are **pleased** to announce.', 'key_areas' => ['Risk factors'], 'notes' => ['Bring your ID.'],
            'nomination_url' => 'https://forms.example.com/x', 'nomination_label' => 'Nominate now', 'closing' => 'See you there.', 'signature' => 'L&D Team',
            'contact_name' => 'Rima', 'contact_email' => 'rima@example.com', 'venue_note' => '17th floor', 'speakers' => [$one->id, $two->id],
        ]))->assertSessionHasNoErrors();

        $html = $this->actingAs(User::factory()->create())->get(route('sessions.announcement.show', $session->id))->assertOk()
            ->assertSeeInOrder(['Dear Colleagues,', 'pleased', 'Event Details', 'Speakers:', 'Dr. A', 'Cardiologist, Medix', 'Twenty years in practice.', 'Dr. B', 'Venue:', 'Synergy', '17th floor', 'Nomination link:', 'forms.example.com', 'Contact:', 'Rima', 'Key Discussion Areas', 'Risk factors', 'Important Notes', 'Bring your ID.', 'See you there.', 'Regards,', 'L&amp;D Team'], false)
            ->assertSee('Nominate now')->assertSee('Download as PDF')->assertDontSee('Old description')->getContent();
        $this->assertStringContainsString('<strong>pleased</strong>', $html);
    }

    public function test_defaults_and_bangla_fallbacks(): void
    {
        $session = $this->makeSession(['description' => 'From the session', 'outline' => "• One\n• Two", 'summary' => 'A note']);
        $a = SessionAnnouncement::create(['session_id' => $session->id, 'closes_at' => now()->addDays(3), 'status' => 'open', 'audience_mode' => 'everyone', 'lang_bn' => ['greeting' => 'প্রিয় সবাই,']]);
        $a->load('session.days', 'session.speakers', 'session.trainer', 'files');

        $en = AnnouncementLetter::build($a, 'en');
        $this->assertSame('Dear All,', $en['greeting']);
        $this->assertSame('From the session', $en['intro']);   // no letter intro: the older fields fill in
        $this->assertSame(['One', 'Two'], $en['key_areas']);
        $this->assertSame(['A note'], $en['notes']);
        $this->assertSame('Learning & Development', $en['signature']);
        $this->assertStringContainsString('Kindly show your interest by', $en['closing']);

        $bn = AnnouncementLetter::build($a, 'bn');
        $this->assertSame('প্রিয় সবাই,', $bn['greeting']);   // the Bangla text where written ...
        $this->assertSame('From the session', $bn['intro']);  // ... English where not
    }

    public function test_a_first_announcement_form_starts_from_the_session_text_and_a_later_one_can_copy_a_letter(): void
    {
        $lnd = $this->lnd();
        $first = $this->makeSession(['title' => 'Batch one', 'description' => 'Session intro', 'outline' => "A\nB", 'summary' => 'N1']);
        $this->actingAs($lnd)->get(route('sessions.announce', $first->id))->assertOk()->assertSee('Session intro')
            ->assertViewHas('announcement', fn ($a) => $a->key_areas === ['A', 'B'] && $a->notes === ['N1'] && $a->intro === 'Session intro');

        $this->actingAs($lnd)->post(route('sessions.announce.save', $first->id), $this->payload(['greeting' => 'Hello team,', 'intro' => 'Letter intro', 'key_areas' => ['Alpha'], 'signature' => 'Team X']));
        $earlier = SessionAnnouncement::firstOrFail();
        $second = $this->makeSession(['title' => 'Batch two', 'batch_no' => '2']);

        $this->actingAs($lnd)->get(route('sessions.announce', ['id' => $second->id, 'copy' => $earlier->id]))->assertOk()->assertSee('Hello team,')->assertSee('Letter intro')->assertSee('Team X')->assertSee('Batch one');
    }

    public function test_the_announcement_can_be_downloaded_as_a_pdf_by_people_it_reaches(): void
    {
        $session = $this->makeSession();
        SessionAnnouncement::create(['session_id' => $session->id, 'closes_at' => now()->addDays(3), 'status' => 'open', 'audience_mode' => 'everyone', 'intro' => 'Hello']);
        $person = User::factory()->create();

        $response = $this->actingAs($person)->get(route('sessions.announcement.pdf', $session->id))->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $response->assertHeader('content-type', 'application/pdf');

        SessionAnnouncement::firstOrFail()->update(['audience_mode' => 'selected']);   // nobody chosen: the person is not reached
        $this->actingAs($person)->get(route('sessions.announcement.pdf', $session->id))->assertNotFound();
    }

    public function test_the_email_carries_the_letter(): void
    {
        $session = $this->makeSession(['outline' => 'Ignored because the letter has its own']);
        $a = SessionAnnouncement::create(['session_id' => $session->id, 'closes_at' => now()->addDays(3), 'status' => 'open', 'audience_mode' => 'everyone', 'greeting' => 'Dear Colleagues,', 'intro' => 'We are **pleased**.', 'key_areas' => ['Risk factors'], 'notes' => ['Bring ID'], 'nomination_url' => 'https://forms.example.com/x', 'nomination_label' => 'Nominate now', 'signature' => 'L&D Team']);
        $path = Storage::disk('local')->putFileAs('announcements/'.$a->id, UploadedFile::fake()->image('cover.png', 300, 200), 'c.png');
        $a->files()->create(['name' => 'cover.png', 'path' => $path, 'size' => 500, 'mime' => 'image/png']);

        $html = (new SessionAnnounced('Rima', $a->load('session.trainer', 'session.days', 'session.speakers', 'files')))->render();

        foreach (['Dear Colleagues,', 'We are pleased.', 'Event Details', 'Venue:', 'Key Discussion Areas', 'Risk factors', 'Important Notes', 'Bring ID', 'Nominate now', 'forms.example.com', 'L&amp;D Team'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringContainsString('<img src="data:image', $html);   // the cover is inside the message (rendered inline here, a cid: part when sent)
        $this->assertStringNotContainsString('Ignored because', $html);
        $this->assertStringContainsString($session->title, $html);   // the letter names the session, not only the subject line

        // a big picture is not embedded: it would be repeated in every message sent to the whole audience
        $a->files()->update(['size' => 400 * 1024]);
        $this->assertStringNotContainsString('<img src="data:image', (new SessionAnnounced('Rima', $a->fresh()->load('session.trainer', 'session.days', 'session.speakers', 'files')))->render());
    }

    public function test_trainer_details_are_edited_and_shown_in_the_trainer_list(): void
    {
        $lnd = $this->lnd();
        $trainer = TrainingTrainer::create(['name' => 'Dr. A', 'type' => 'external']);

        $this->actingAs($lnd)->get(route('sessions.trainers.edit', $trainer->id))->assertOk()->assertSee('Designation');
        $this->actingAs($lnd)->post(route('sessions.trainers.update', $trainer->id), ['name' => 'Dr. A', 'designation' => 'Professor', 'bio' => 'Short bio'])->assertRedirect(route('sessions.trainers'));
        $this->assertSame('Professor', $trainer->fresh()->designation);
        $this->actingAs($lnd)->get(route('sessions.trainers'))->assertSee('Professor');
        $this->actingAs(User::factory()->create())->get(route('sessions.trainers.edit', $trainer->id))->assertForbidden();
    }
}
