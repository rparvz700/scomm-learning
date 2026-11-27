<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnrollmentDecision extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public Course $course, public bool $approved) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->approved ? 'Enrollment approved: ' : 'Enrollment not approved: ').$this->course->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.enrollment-decision');
    }
}
