<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The monthly "your team's sessions" e-mail to a manager. */
class TrainingCalendarMail extends Mailable
{
    /** @param list<array<string, mixed>> $items */
    public function __construct(public string $name, public string $monthLabel, public array $items) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('ui.sessions.mail_subject', ['month' => $this->monthLabel]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.training-calendar');
    }
}
