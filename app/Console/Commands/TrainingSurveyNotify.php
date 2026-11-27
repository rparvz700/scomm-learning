<?php

namespace App\Console\Commands;

use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Notifications\LearningNotice;
use App\Services\Training\SurveyService;
use Illuminate\Console\Command;

/** Tells people their survey is open: participants who attended, and the managers of participants. Each person is told once per session. */
class TrainingSurveyNotify extends Command
{
    protected $signature = 'training:survey-notify';

    protected $description = 'Notify participants and managers whose session survey window is open';

    public function handle(SurveyService $surveys): int
    {
        $sent = 0;

        foreach (TrainingSession::where('status', 'published')->whereNotNull('survey_expiry')->get() as $session) {
            if ($surveys->windowState($session, 'participant') !== 'open') {
                continue;
            }
            foreach (TrainingParticipant::where('session_id', $session->id)->pluck('user_id') as $userId) {
                $user = User::find($userId);
                if ($user && $user->active_status === User::STATUS_ACTIVE && $surveys->attended($session, (int) $userId)) {
                    $sent += $this->notify($session, $user, 'participant', 'survey_open', route('sessions.survey', $session->id), $session->survey_expiry->toDateString());
                }
            }
        }

        foreach (TrainingSession::where('status', 'published')->whereNotNull('manager_survey_expiry')->get() as $session) {
            if ($surveys->windowState($session, 'manager') !== 'open') {
                continue;
            }
            $managerIds = User::whereIn('id', TrainingParticipant::where('session_id', $session->id)->select('user_id'))->whereNotNull('manager_id')->distinct()->pluck('manager_id');
            foreach (User::whereIn('id', $managerIds)->get() as $manager) {
                if ($manager->active_status === User::STATUS_ACTIVE) {
                    $sent += $this->notify($session, $manager, 'manager', 'team_survey_open', route('sessions.team_survey', $session->id), $session->manager_survey_expiry->toDateString());
                }
            }
        }
        $this->info("Survey notices sent: {$sent}");

        return self::SUCCESS;
    }

    private function notify(TrainingSession $session, User $user, string $audience, string $kind, string $url, string $due): int
    {
        $row = TrainingSurveySubmission::firstOrCreate(
            ['session_id' => $session->id, 'email' => mb_strtolower($user->email), 'audience' => $audience],
            ['user_id' => $user->id, 'status' => TrainingSurveySubmission::PENDING],
        );
        if ($row->isDone() || $row->mail_sent_at) {
            return 0;
        }
        $user->notify(new LearningNotice($kind, $session->title, $url, $due));
        $row->forceFill(['mail_sent_at' => now()])->save();

        return 1;
    }
}
