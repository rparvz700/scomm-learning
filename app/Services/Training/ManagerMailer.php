<?php

namespace App\Services\Training;

use App\Mail\TrainingCalendarMail;
use App\Models\Training\TrainingMailBatch;
use App\Models\Training\TrainingMailExclusion;
use App\Models\Training\TrainingMailMessage;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The monthly e-mail to managers: which of their people are in a session this month. L&D compiles a batch, reviews it, then sends it.
 * Delivery follows config('training.mail_mode'): log (nothing leaves the server), redirect (everything to one test address) or live.
 */
class ManagerMailer
{
    /** Build (or rebuild) the draft batch for a month, "Y-m". */
    public function compile(string $month, ?int $createdBy = null): TrainingMailBatch
    {
        $from = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();

        return DB::transaction(function () use ($month, $from, $to, $createdBy) {
            TrainingMailBatch::where('month', $month)->where('status', 'draft')->get()->each(function (TrainingMailBatch $old) {
                $old->messages()->delete();
                $old->delete();
            });
            $batch = TrainingMailBatch::create(['month' => $month, 'status' => 'draft', 'created_by' => $createdBy]);

            $sessions = TrainingSession::where('status', 'published')->get()->keyBy('id')->toBase();
            $days = TrainingSessionDay::whereBetween('date', [$from->toDateString().' 00:00:00', $to->toDateString().' 23:59:59'])->whereIn('session_id', $sessions->keys())->orderBy('date')->get()->groupBy('session_id');
            // a session without day rows counts on its start date
            $dateless = $sessions->filter(fn ($s) => ! TrainingSessionDay::where('session_id', $s->id)->exists() && $s->starts_at && $s->starts_at->between($from, $to));
            $inMonth = $sessions->only($days->keys()->all())->union($dateless);

            $byManager = [];
            foreach (TrainingParticipant::whereIn('session_id', $inMonth->keys())->get() as $participant) {
                $person = User::find($participant->user_id);
                $managerId = $person?->getAttribute('manager_id');
                if (! $person || ! $managerId) {
                    continue;
                }
                $byManager[$managerId][$participant->session_id][] = $person->name;
            }

            $excluded = TrainingMailExclusion::where('active', true)->pluck('email')->map(fn ($e) => mb_strtolower($e))->flip();
            foreach ($byManager as $managerId => $bySession) {
                $manager = User::find($managerId);
                $items = [];
                foreach ($bySession as $sessionId => $names) {
                    $s = $inMonth[$sessionId];
                    $dates = isset($days[$sessionId]) ? $days[$sessionId]->map(fn ($d) => $d->date->translatedFormat('j M'))->implode(', ') : $s->starts_at?->translatedFormat('j M');
                    $items[] = ['session_id' => $sessionId, 'title' => $s->title, 'dates' => $dates, 'location' => $s->location, 'mode' => $s->mode, 'people' => array_values(array_unique($names))];
                }
                $status = 'pending';
                $note = null;
                if (! $manager || ! $manager->email) {
                    [$status, $note] = ['skipped', 'no_email'];
                } elseif ($manager->active_status !== User::STATUS_ACTIVE) {
                    [$status, $note] = ['skipped', 'inactive'];
                } elseif ($excluded->has(mb_strtolower($manager->email))) {
                    [$status, $note] = ['skipped', 'excluded'];
                }
                TrainingMailMessage::create(['batch_id' => $batch->id, 'manager_id' => $manager?->id, 'email' => (string) $manager?->email, 'name' => $manager?->name, 'items' => $items, 'status' => $status, 'note' => $note]);
            }

            return $batch;
        });
    }

    /** Send every pending message of a draft batch. @return array{sent: int, failed: int} */
    public function send(TrainingMailBatch $batch): array
    {
        $mode = (string) config('training.mail_mode', 'log');
        $redirect = config('training.mail_redirect');
        $sent = $failed = 0;

        foreach ($batch->messages()->where('status', 'pending')->get() as $message) {
            try {
                $mail = new TrainingCalendarMail((string) $message->name, Carbon::createFromFormat('Y-m-d', $batch->month.'-01')->translatedFormat('F Y'), (array) $message->items);
                if ($mode === 'live') {
                    Mail::to($message->email)->send($mail);
                } elseif ($mode === 'redirect' && $redirect) {
                    Mail::to($redirect)->send($mail);
                } else {
                    Log::info('Manager e-mail (log mode): '.$message->email, ['items' => $message->items]);
                }
                $message->forceFill(['status' => 'sent', 'sent_at' => now(), 'note' => $mode === 'live' ? null : $mode])->save();
                $sent++;
            } catch (\Throwable $e) {
                $message->forceFill(['status' => 'failed', 'note' => mb_substr($e->getMessage(), 0, 250)])->save();
                $failed++;
            }
        }
        $batch->forceFill(['status' => 'sent', 'sent_at' => now()])->save();

        return ['sent' => $sent, 'failed' => $failed];
    }
}
