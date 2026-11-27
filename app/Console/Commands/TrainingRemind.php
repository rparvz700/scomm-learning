<?php

namespace App\Console\Commands;

use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Notifications\LearningNotice;
use Illuminate\Console\Command;

/** Reminds participants the day before a session day. Run daily; a person gets at most one reminder per session and day. */
class TrainingRemind extends Command
{
    protected $signature = 'training:remind';

    protected $description = 'Notify participants of live sessions that take place tomorrow';

    public function handle(): int
    {
        $tomorrow = now()->addDay()->toDateString();
        $sent = 0;

        foreach (TrainingSessionDay::whereDate('date', $tomorrow)->get() as $day) {
            $session = TrainingSession::where('status', 'published')->find($day->session_id);
            if (! $session) {
                continue;
            }
            foreach (TrainingParticipant::where('session_id', $session->id)->pluck('user_id') as $userId) {
                $user = User::find($userId);
                if ($user && $user->active_status === User::STATUS_ACTIVE && ! $this->alreadySent($user, $session, $tomorrow)) {
                    $user->notify(new LearningNotice('session_reminder', $session->title, route('sessions.show', $session->id), $tomorrow));
                    $sent++;
                }
            }
        }
        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }

    private function alreadySent(User $user, TrainingSession $session, string $date): bool
    {
        $url = route('sessions.show', $session->id);

        return $user->notifications()->where('data', 'like', '%session_reminder%')->get()
            ->contains(fn ($n) => ($n->data['url'] ?? null) === $url && ($n->data['due'] ?? null) === $date);
    }
}
