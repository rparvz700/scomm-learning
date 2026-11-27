<?php

namespace App\Mail;

use App\Models\Training\TrainingSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The outcome of a person's interest: approved, waiting list or not taken. */
class SessionInterestDecided extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public TrainingSession $session, public string $kind, public ?string $note = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('ui.ann.mail_decided_subject_'.$this->kind, ['title' => $this->session->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.session-interest-decided');
    }
}
