<?php

namespace App\Services\Training;

use App\Models\Training\SessionAnnouncement;
use App\Models\Training\TrainingTrainer;
use App\Support\LightText;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Everything the letter shows, worked out once for the page, the card, the e-mail, the preview and the PDF so they cannot drift apart.
 * Letter fields come first; the older fields (message, the session's description, outline and summary) fill in where a letter field is empty.
 * In Bangla each text falls back to English when no Bangla version was written.
 */
class AnnouncementLetter
{
    /** @return array<string, mixed> */
    public static function build(SessionAnnouncement $announcement, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $en = $locale === 'en';
        $session = $announcement->session;
        $bn = $locale === 'bn' ? (array) ($announcement->lang_bn ?? []) : [];
        $text = fn (string $field, ?string $fallback = null) => trim((string) ($bn[$field] ?? '')) !== '' ? trim((string) $bn[$field]) : (trim((string) $announcement->{$field}) !== '' ? trim((string) $announcement->{$field}) : $fallback);
        $list = function (string $field, ?string $fallbackText) use ($announcement, $bn): array {
            $own = array_values(array_filter(array_map('trim', (array) ($bn[$field] ?? [])), fn ($v) => $v !== ''));
            $base = array_values(array_filter(array_map('trim', (array) ($announcement->{$field} ?? [])), fn ($v) => $v !== ''));

            return $own ?: ($base ?: self::lines($fallbackText));
        };

        $dateFmt = $en ? 'jS F, Y (l)' : 'j F, Y (l)';
        $timeFmt = $en ? 'h:i A' : 'H:i';
        $days = $session->days;
        $dates = $days->map(fn ($d) => $d->date->translatedFormat($dateFmt))->all() ?: ($session->starts_at ? [$session->starts_at->translatedFormat($dateFmt)] : []);
        $times = $days->filter(fn ($d): bool => ! empty($d->starts_at))->map(fn ($d) => Carbon::parse($d->starts_at)->format($timeFmt).($d->ends_at ? ' – '.Carbon::parse($d->ends_at)->format($timeFmt) : ''))->unique()->values()->all();

        $files = $announcement->files->filter(fn ($f) => Storage::disk('local')->exists($f->path))->values();
        $images = $files->filter(fn ($f) => str_starts_with((string) $f->mime, 'image/'))->values();
        $cover = $announcement->cover_file_id ? $images->firstWhere('id', $announcement->cover_file_id) : null;
        $cover ??= $images->first();

        $deadline = $announcement->closes_at->translatedFormat($en ? 'jS F, Y (l), h:i A' : 'j F, Y (l), H:i');
        $intro = $text('intro', $announcement->message ?: $session->description);
        $nomination = $announcement->nomination_url && preg_match('#^https?://#i', $announcement->nomination_url)
            ? ['url' => $announcement->nomination_url, 'label' => $announcement->nomination_label ?: __('ui.ann.nominate'), 'host' => parse_url($announcement->nomination_url, PHP_URL_HOST)] : null;

        return [
            'locale' => $locale, 'session' => $session, 'announcement' => $announcement,
            'greeting' => $text('greeting', __('ui.ann.greeting')),
            'intro' => $intro, 'intro_html' => $intro ? LightText::html($intro) : null,
            'speakers' => self::speakers($announcement),
            'venue' => $session->location, 'venue_note' => $announcement->venue_note,
            'dates' => $dates, 'times' => $times, 'seats' => $announcement->seats,
            'key_areas' => $list('key_areas', $session->outline), 'notes' => $list('notes', $session->summary),
            'nomination' => $nomination,
            'contact' => array_filter(['name' => $announcement->contact_name, 'email' => $announcement->contact_email, 'phone' => $announcement->contact_phone]),
            'deadline' => $deadline,
            'closing' => $text('closing') ?: __('ui.ann.closing', ['when' => $deadline]),
            'closing_html' => LightText::html($text('closing') ?: __('ui.ann.closing', ['when' => $deadline])),
            'signature' => $text('signature', __('ui.ann.signature_default')),
            'cover' => $cover, 'images' => $images, 'documents' => $files->reject(fn ($f) => str_starts_with((string) $f->mime, 'image/'))->values(),
            'time_label' => $times[0] ?? null,
        ];
    }

    /** One bullet per line, list marks typed by hand removed. @return list<string> */
    public static function lines(?string $text): array
    {
        return collect(preg_split('/\R/u', (string) $text))->map(fn ($l) => trim((string) preg_replace('/^[\s•·\-–*]+/u', '', $l)))->filter()->values()->all();
    }

    /** The speakers of the letter: the ones L&D listed in order, else the session's trainer. @return Collection<int, TrainingTrainer> */
    public static function speakers(SessionAnnouncement $announcement): Collection
    {
        $session = $announcement->session;
        $listed = $session->speakers;

        return $listed->isNotEmpty() ? $listed : collect($session->trainer ? [$session->trainer] : []);
    }

    /** "Name, designation, institute" for one speaker. */
    public static function speakerLine(TrainingTrainer $trainer): string
    {
        return collect([$trainer->name, $trainer->designation, $trainer->institute])->filter(fn ($v) => trim((string) $v) !== '')->implode(', ');
    }
}
