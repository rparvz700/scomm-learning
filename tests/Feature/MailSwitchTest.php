<?php

namespace Tests\Feature;

use App\Mail\SessionInterestDecided;
use App\Models\Training\TrainingSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function send(): void
    {
        $session = TrainingSession::create(['title' => 'Workshop', 'mode' => 'offline', 'status' => 'published', 'starts_at' => now()]);
        Mail::to('someone@example.com')->send(new SessionInterestDecided('Someone', $session, 'approved'));
    }

    public function test_nothing_is_sent_while_the_master_switch_is_off(): void
    {
        config(['mail.enabled' => false, 'mail.default' => 'array']);

        $this->send();

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_mail_goes_out_when_the_switch_is_on(): void
    {
        config(['mail.enabled' => true, 'mail.default' => 'array']);

        $this->send();

        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_the_shipped_settings_keep_mail_off(): void
    {
        $this->assertStringContainsString('MAIL_ENABLED=false', (string) file_get_contents(base_path('.env.example')));
    }
}
