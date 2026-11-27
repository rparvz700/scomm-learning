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

/** Reminder for employees who have not finished a mandatory course. */
class CourseReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public Course $course) {}

    public function envelope(): Envelope
    {
        $deadline = $this->course->est_completion_date?->format('F j, Y');

        return new Envelope(
            subject: 'Reminder: complete "'.$this->course->title.'"'.($deadline ? ' by '.$deadline : ''),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.course-reminder');
    }
}
