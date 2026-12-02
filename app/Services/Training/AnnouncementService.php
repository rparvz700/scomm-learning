<?php

namespace App\Services\Training;

use App\Jobs\NotifyAnnouncementAudience;
use App\Mail\SessionAnnounced;
use App\Mail\SessionInterestDecided;
use App\Models\Training\SessionAnnouncement;
use App\Models\Training\SessionInterest;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\User;
use App\Notifications\LearningNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Announcing a session, taking interest, and L&D's decisions (approve within the seat limit, waitlist, decline). */
class AnnouncementService
{
    /** Open the announcement and tell everyone it reaches (portal notice and e-mail with the attachments). Returns how many were told. */
    /** Open the announcement and start telling its audience. Returns how many people it will reach. */
    public function publish(SessionAnnouncement $announcement): int
    {
        $announcement->update(['status' => 'open', 'published_at' => $announcement->published_at ?? now()]);
        $reach = $this->audience($announcement)->count();
        NotifyAnnouncementAudience::dispatch($announcement->id);

        return $reach;
    }

    /** People the announcement reaches who are not already in the session. */
    private function audience(SessionAnnouncement $announcement): Builder
    {
        $already = TrainingParticipant::where('session_id', $announcement->session_id)->pluck('user_id');

        return $announcement->audienceQuery()->whereNotIn('id', $already);
    }

    /** The notice and the letter for every person (the work behind the job; the letter is loaded once, not once per person). */
    public function notifyAudience(SessionAnnouncement $announcement): int
    {
        $announcement->load('session.trainer', 'session.days', 'session.speakers', 'files');
        $session = $announcement->session;
        $link = route('sessions.announcement.show', $session->id);
        $closes = $announcement->closes_at->format('j M Y, H:i');
        $told = 0;

        $this->audience($announcement)->orderBy('id')->chunkById(200, function ($users) use ($announcement, $session, $link, $closes, &$told) {
            foreach ($users as $user) {
                /** @var User $user */
                $user->notify(new LearningNotice('session_announced', $session->title, $link, $closes));
                $this->mail($user, new SessionAnnounced($user->name, $announcement));
                $told++;
            }
        });

        return $told;
    }

    /** @throws AnnouncementException */
    public function express(SessionAnnouncement $announcement, User $user, ?string $note = null): SessionInterest
    {
        if (! $announcement->isOpen()) {
            throw new AnnouncementException('closed');
        }
        if (! $announcement->reaches($user)) {
            throw new AnnouncementException('not_for_you');
        }
        if (TrainingParticipant::where('session_id', $announcement->session_id)->where('user_id', $user->id)->exists()) {
            throw new AnnouncementException('already_in');
        }

        $existing = SessionInterest::where('announcement_id', $announcement->id)->where('user_id', $user->id)->first();
        if ($existing && ! in_array($existing->status, ['withdrawn'], true)) {
            throw new AnnouncementException('already_interested');   // approved, waitlisted and declined decisions are not reopened by the person
        }

        return SessionInterest::updateOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['session_id' => $announcement->session_id, 'status' => 'interested', 'note' => $note ? mb_substr($note, 0, 500) : null, 'source' => 'self', 'lnd_note' => null, 'decided_by' => null, 'decided_at' => null],
        );
    }

    /** The person takes their interest back (only while L&D has not decided). @throws AnnouncementException */
    public function withdraw(SessionAnnouncement $announcement, User $user): void
    {
        $interest = SessionInterest::where('announcement_id', $announcement->id)->where('user_id', $user->id)->first();
        if (! $interest || ! in_array($interest->status, ['interested', 'waitlisted'], true)) {
            throw new AnnouncementException('cannot_withdraw');
        }
        $interest->update(['status' => 'withdrawn']);
    }

    /**
     * Approve one person: they become a participant of the session. The seat limit is hard: with no seat left nothing changes.
     *
     * @throws AnnouncementException
     */
    public function approve(SessionInterest $interest, User $by, ?string $note = null): void
    {
        $announcement = $interest->announcement;
        if ($interest->status === 'approved') {
            return;
        }

        DB::transaction(function () use ($interest, $announcement, $by, $note) {
            // lock the announcement row so two people deciding at once cannot take the last seat twice
            SessionAnnouncement::whereKey($announcement->id)->lockForUpdate()->first();
            if ($announcement->seats !== null && $announcement->seatsTaken() >= $announcement->seats) {
                throw new AnnouncementException('no_seats');
            }
            $user = $interest->user;
            $session = $announcement->session;
            $participant = TrainingParticipant::firstOrCreate(['session_id' => $session->id, 'user_id' => $user->id], ['company' => $user->company_name, 'source' => 'announcement']);
            $interest->update(['status' => 'approved', 'lnd_note' => $note ?: null, 'decided_by' => $by->id, 'decided_at' => now()]);
            if ($participant->wasRecentlyCreated) {
                $session->syncRecord($user->id);
            }
        });

        $this->tell($interest->fresh(['user', 'session']), 'approved', $note);
    }

    /** Waitlist or decline one person (with a note they will see). */
    public function mark(SessionInterest $interest, string $status, User $by, ?string $note = null): void
    {
        if (! in_array($status, ['waitlisted', 'declined'], true)) {
            throw new AnnouncementException('bad_action');
        }
        if ($interest->status === 'approved') {
            $this->unapprove($interest);
        }
        $interest->update(['status' => $status, 'lnd_note' => $note ?: null, 'decided_by' => $by->id, 'decided_at' => now()]);
        $this->tell($interest->fresh(['user', 'session']), $status === 'waitlisted' ? 'waitlisted' : 'declined', $note);
    }

    /** L&D puts people on the list themselves (this works after the cutoff too, which is how the waiting list is filled late). @return int how many were added */
    public function addPeople(SessionAnnouncement $announcement, Collection $users, string $status, User $by, string $source = 'lnd'): int
    {
        $added = 0;
        foreach ($users as $user) {
            if (TrainingParticipant::where('session_id', $announcement->session_id)->where('user_id', $user->id)->exists()) {
                continue;
            }
            $interest = SessionInterest::firstOrNew(['announcement_id' => $announcement->id, 'user_id' => $user->id]);
            if ($interest->exists && in_array($interest->status, ['approved'], true)) {
                continue;
            }
            $interest->fill(['session_id' => $announcement->session_id, 'status' => 'waitlisted', 'source' => $interest->exists ? $interest->source : $source, 'decided_by' => $by->id, 'decided_at' => now()])->save();
            $added++;
            if ($status === 'approved') {
                try {
                    $this->approve($interest, $by);
                } catch (AnnouncementException) {
                    // no seat left: the person stays on the waiting list
                }
            } else {
                $this->tell($interest->fresh(['user', 'session']), 'waitlisted', null);
            }
        }

        return $added;
    }

    /**
     * People who showed interest in earlier batches of the same training (same title) and were not taken: waiting, interested or declined for now.
     *
     * @return Collection<int, SessionInterest>
     */
    public function pool(SessionAnnouncement $announcement): Collection
    {
        $title = mb_strtolower(trim((string) $announcement->session->title));
        $sessionIds = TrainingSession::query()->where('id', '!=', $announcement->session_id)->whereRaw('lower(trim(title)) = ?', [$title])->pluck('id');
        $here = SessionInterest::where('announcement_id', $announcement->id)->whereIn('status', ['interested', 'approved', 'waitlisted'])->pluck('user_id');
        $inSession = TrainingParticipant::where('session_id', $announcement->session_id)->pluck('user_id');

        return SessionInterest::with(['user', 'session'])->whereIn('session_id', $sessionIds)->whereIn('status', ['interested', 'waitlisted'])
            ->whereNotIn('user_id', $here->merge($inSession))->orderBy('created_at')->get()->unique('user_id')->values();
    }

    /**
     * The open announcements this person can answer, with their own interest and the seats left. Used by Home and the open sessions page.
     *
     * @return Collection<int, array{announcement: SessionAnnouncement, session: TrainingSession|null, interest: SessionInterest|null, left: int|null}>
     */
    public function openFor(User $user, ?int $limit = null): Collection
    {
        $joined = TrainingParticipant::where('user_id', $user->id)->pluck('session_id')->flip();
        $rows = SessionAnnouncement::with(['session.trainer', 'session.days', 'session.speakers', 'files'])->openNow()->whereHas('session', fn ($q) => $q->where('status', 'published'))->orderByDesc('published_at')->orderByDesc('id')->get()
            ->reject(fn (SessionAnnouncement $a) => $joined->has($a->session_id))
            ->filter(fn (SessionAnnouncement $a) => $a->reaches($user));
        $interests = SessionInterest::where('user_id', $user->id)->whereIn('announcement_id', $rows->pluck('id'))->get()->keyBy('announcement_id');
        $rows = $rows->map(fn (SessionAnnouncement $a) => ['announcement' => $a, 'session' => $a->session, 'interest' => $interests->get($a->id), 'left' => $a->seatsLeft()])->values();

        return $limit ? $rows->take($limit) : $rows;
    }

    private function unapprove(SessionInterest $interest): void
    {
        TrainingParticipant::where('session_id', $interest->session_id)->where('user_id', $interest->user_id)->delete();
        $session = $interest->session;
        $session->item()?->records()->where('user_id', $interest->user_id)->delete();
        TrainingAttendance::whereIn('session_day_id', $session->days()->pluck('id'))->where('user_id', $interest->user_id)->delete();
    }

    /** Portal notice and e-mail for a decision. */
    private function tell(SessionInterest $interest, string $kind, ?string $note): void
    {
        $user = $interest->user;
        $session = $interest->session;
        $url = $kind === 'approved' ? route('sessions.show', $session->id) : route('sessions.announcement.show', $session->id);
        $user->notify(new LearningNotice('interest_'.$kind, $session->title, $url, $session->starts_at?->format('j M Y'), $note));
        $this->mail($user, new SessionInterestDecided($user->name, $session, $kind, $note));
    }

    /** E-mail never blocks or breaks the action: a failure is logged and the portal notice still stands. */
    private function mail(User $user, object $mailable): void
    {
        if (! $user->email) {
            return;
        }
        try {
            Mail::to($user->email)->queue($mailable);
        } catch (Throwable $e) {
            Log::warning('Announcement e-mail failed for user '.$user->id.': '.$e->getMessage());
        }
    }
}
