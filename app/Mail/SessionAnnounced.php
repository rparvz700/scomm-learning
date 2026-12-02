<?php

namespace App\Mail;

use App\Models\Training\SessionAnnouncement;
use App\Services\Training\AnnouncementLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/** "A session is open for you": details, the cutoff, the attached documents and a link into the portal to show interest. */
class SessionAnnounced extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public SessionAnnouncement $announcement) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('ui.ann.mail_subject', ['title' => $this->announcement->session->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.session-announced', with: ['coverData' => $this->cover()]);
    }

    /** The cover picture, embedded in the e-mail body (small pictures only). @return array{bytes: string, name: string, mime: string}|null */
    private function cover(): ?array
    {
        $cover = AnnouncementLetter::build($this->announcement)['cover'];
        if (! $cover || $cover->size > 300 * 1024) {   // sent to everyone it reaches: a bigger picture would make over a gigabyte of mail
            return null;
        }

        return ['bytes' => (string) Storage::disk('local')->get($cover->path), 'name' => $cover->name, 'mime' => (string) ($cover->mime ?: 'image/png')];
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return $this->announcement->files->filter(fn ($file) => Storage::disk('local')->exists($file->path))->map(fn ($file) => Attachment::fromStorageDisk('local', $file->path)->as($file->name)->withMime($file->mime ?: 'application/octet-stream'))->all();
    }
}
