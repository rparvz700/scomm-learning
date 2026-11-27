<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSurveyAnswer;
use App\Models\Training\TrainingSurveyQuestion;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use App\Services\Achievements\AchievementService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The learning-impact survey that follows a session: a participant survey and a manager ("HoD") survey, each with its own window.
 * Scoring is the old application's: every KPI is the mean of its answers (1 to 5) and the index is the mean of the KPI means.
 */
class SurveyService
{
    public const PARTICIPANT = TrainingSurveyQuestion::PARTICIPANT;

    public const MANAGER = TrainingSurveyQuestion::MANAGER;

    /** open | upcoming | closed (past its end date, or no window set) */
    public function windowState(TrainingSession $session, string $audience): string
    {
        [$start, $end] = $audience === self::MANAGER ? [$session->manager_survey_start, $session->manager_survey_expiry] : [$session->survey_start, $session->survey_expiry];
        $today = now()->startOfDay();

        if (! $end || $today->gt($end)) {
            return 'closed';
        }

        return $start && $today->lt($start) ? 'upcoming' : 'open';
    }

    /** One survey from the person's point of view: open | upcoming | closed | done | not_attended. */
    public function state(TrainingSession $session, string $audience, ?TrainingSurveySubmission $submission): string
    {
        if ($submission?->isDone()) {
            return $submission->status === TrainingSurveySubmission::NOT_ATTENDED ? 'not_attended' : 'done';
        }

        return $this->windowState($session, $audience);
    }

    /**
     * My surveys: those about sessions I took part in, and (for managers) about sessions my team took part in. Closed ones I never answered are left out.
     *
     * @return array{participant: Collection<int, array{session: TrainingSession, submission: TrainingSurveySubmission|null, state: string}>, team: Collection<int, array{session: TrainingSession, submission: TrainingSurveySubmission|null, state: string}>}
     */
    public function listsFor(User $user): array
    {
        $email = mb_strtolower($user->email);
        // sessions already answered stay listed even when the session has no survey window (older, imported sessions)
        $answered = fn (string $audience) => TrainingSurveySubmission::where('email', $email)->where('audience', $audience)->select('session_id');
        $mine = TrainingSession::where('status', 'published')
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('survey_expiry')->whereIn('id', TrainingParticipant::where('user_id', $user->id)->select('session_id')))
                ->orWhereIn('id', $answered('participant')))
            ->orderByDesc('starts_at')->limit(100)->get();
        $submissions = TrainingSurveySubmission::where('email', $email)->whereIn('session_id', $mine->pluck('id'))->where('audience', 'participant')->get()->keyBy('session_id');
        $participant = $mine->map(fn (TrainingSession $s) => ['session' => $s, 'submission' => $submissions->get($s->id), 'state' => $this->state($s, 'participant', $submissions->get($s->id))])
            ->filter(fn ($row) => $row['submission']?->isDone() || $row['state'] !== 'closed')->values();

        $reports = User::where('manager_id', $user->id)->pluck('id');
        $sessions = TrainingSession::where('status', 'published')
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('manager_survey_expiry')->whereIn('id', TrainingParticipant::whereIn('user_id', $reports)->select('session_id')))
                ->orWhereIn('id', $answered('manager')))
            ->orderByDesc('starts_at')->limit(100)->get();
        $done = TrainingSurveySubmission::where('email', $email)->whereIn('session_id', $sessions->pluck('id'))->where('audience', 'manager')->get()->keyBy('session_id');
        $team = $sessions->map(fn (TrainingSession $s) => ['session' => $s, 'submission' => $done->get($s->id), 'state' => $this->state($s, 'manager', $done->get($s->id))])
            ->filter(fn ($row) => $row['submission']?->isDone() || $row['state'] !== 'closed')->values();

        return ['participant' => $participant, 'team' => $team];
    }

    /** Questions for this session's focus (plus general ones without a focus). @return Collection<int, TrainingSurveyQuestion> */
    public function questions(TrainingSession $session, string $audience): Collection
    {
        return TrainingSurveyQuestion::with('kpi')->where('audience', $audience)
            ->where(fn ($q) => $q->where('focus', $session->focus)->orWhereNull('focus')->orWhere('focus', ''))
            ->orderBy('kpi_id')->orderBy('id')->get();
    }

    public function submissionFor(TrainingSession $session, User $user, string $audience): ?TrainingSurveySubmission
    {
        return TrainingSurveySubmission::where('session_id', $session->id)->where('email', mb_strtolower($user->email))->where('audience', $audience)->first();
    }

    /**
     * Where each team member stands on this session's participant survey: submitted (with the average and each answer), did not attend, or not yet.
     *
     * @param  Collection<int, User>  $team
     * @return Collection<int, array{user: User, state: string, index: float|null, submitted_at: Carbon|null, answers: Collection<(int|string), mixed>}>
     */
    public function teamProgress(TrainingSession $session, Collection $team): Collection
    {
        $subs = TrainingSurveySubmission::where('session_id', $session->id)->where('audience', 'participant')
            ->whereIn('email', $team->pluck('email')->map(fn ($e) => mb_strtolower((string) $e)))->get()->keyBy('email');
        $answers = TrainingSurveyAnswer::whereIn('submission_id', $subs->pluck('id'))->get()->groupBy('submission_id');

        return $team->map(function (User $member) use ($subs, $answers) {
            $sub = $subs->get(mb_strtolower((string) $member->email));
            $done = $sub?->isDone() ?? false;

            return [
                'user' => $member,
                'state' => ! $done ? 'pending' : ($sub->status === TrainingSurveySubmission::NOT_ATTENDED ? 'not_attended' : 'done'),
                'index' => $done ? $sub->average_index : null,
                'submitted_at' => $done ? $sub->submitted_at : null,
                'answers' => $done ? ($answers->get($sub->id) ?? collect())->pluck('answer', 'question_id') : collect(),
            ];
        })->values();
    }

    /** The people who report to this manager and took part in the session. @return Collection<int, User> */
    public function team(TrainingSession $session, User $manager): Collection
    {
        return User::whereIn('id', TrainingParticipant::where('session_id', $session->id)->select('user_id'))->where('manager_id', $manager->id)->orderBy('name')->get();
    }

    /**
     * Save a submitted survey. Every question needs an answer between 1 and 5; a survey cannot be changed once sent.
     *
     * @param  array<int|string, mixed>  $answers  question id => value
     *
     * @throws SurveyException
     */
    public function submit(TrainingSession $session, User $user, string $audience, array $answers, ?string $openText): TrainingSurveySubmission
    {
        $this->authorize($session, $user, $audience);
        $questions = $this->questions($session, $audience);
        if ($questions->isEmpty()) {
            throw new SurveyException('no_questions');
        }

        $clean = [];
        foreach ($questions as $question) {
            $value = $answers[$question->id] ?? null;
            if (! is_scalar($value) || ! in_array((string) $value, ['1', '2', '3', '4', '5'], true)) {
                throw new SurveyException('incomplete');
            }
            $clean[$question->id] = (int) $value;
        }

        [$kpiScores, $index] = $this->score($questions, $clean);

        $submission = DB::transaction(function () use ($session, $user, $audience, $questions, $clean, $kpiScores, $index, $openText) {
            $submission = $this->row($session, $user, $audience);
            $submission->forceFill(['status' => TrainingSurveySubmission::SUBMITTED, 'submitted_at' => now(), 'average_index' => $index, 'kpi_scores' => $kpiScores, 'open_text' => $openText !== null && trim($openText) !== '' ? mb_substr(trim($openText), 0, 2000) : null])->save();
            foreach ($questions as $question) {
                TrainingSurveyAnswer::updateOrCreate(['submission_id' => $submission->id, 'question_id' => $question->id], ['answer' => (string) $clean[$question->id]]);
            }

            return $submission;
        });
        app(AchievementService::class)->touch($user->id);

        return $submission;
    }

    /** "I did not attend" (participants only). @throws SurveyException */
    public function markNotAttended(TrainingSession $session, User $user): TrainingSurveySubmission
    {
        $this->authorize($session, $user, self::PARTICIPANT);
        $submission = $this->row($session, $user, self::PARTICIPANT);
        $submission->forceFill(['status' => TrainingSurveySubmission::NOT_ATTENDED, 'submitted_at' => now()])->save();

        return $submission;
    }

    /**
     * Mean per KPI, and the mean of those means.
     *
     * @param  Collection<int, TrainingSurveyQuestion>  $questions
     * @param  array<int, int>  $answers
     * @return array{0: array<int, float>, 1: float}
     */
    public function score(Collection $questions, array $answers): array
    {
        $kpis = [];
        foreach ($questions as $question) {
            if (isset($answers[$question->id])) {
                $kpis[$question->kpi_id][] = $answers[$question->id];
            }
        }
        $means = array_map(fn (array $values) => (float) (array_sum($values) / count($values)), $kpis);

        return [$means, $means ? round(array_sum($means) / count($means), 2) : 0.0];
    }

    /** Has this person attended at least one day? Sessions without day rows cannot tell, so everybody counts. */
    public function attended(TrainingSession $session, int $userId): bool
    {
        $days = $session->days()->pluck('id');

        return $days->isEmpty() || TrainingAttendance::where('user_id', $userId)->whereIn('session_day_id', $days)->exists();
    }

    /** @throws SurveyException */
    private function authorize(TrainingSession $session, User $user, string $audience): void
    {
        if ($session->status !== 'published') {
            throw new SurveyException('closed');
        }
        $allowed = $audience === self::MANAGER
            ? $this->team($session, $user)->isNotEmpty()
            : TrainingParticipant::where('session_id', $session->id)->where('user_id', $user->id)->exists();
        if (! $allowed) {
            throw new SurveyException('not_allowed');
        }
        if ($this->windowState($session, $audience) !== 'open') {
            throw new SurveyException($this->windowState($session, $audience));
        }
        $existing = $this->submissionFor($session, $user, $audience);
        if ($existing && $existing->isDone()) {
            throw new SurveyException('already_done');
        }
    }

    private function row(TrainingSession $session, User $user, string $audience): TrainingSurveySubmission
    {
        return TrainingSurveySubmission::firstOrCreate(
            ['session_id' => $session->id, 'email' => mb_strtolower($user->email), 'audience' => $audience],
            ['user_id' => $user->id, 'status' => TrainingSurveySubmission::PENDING],
        );
    }

    /** Is this date inside the window? (helper for views) */
    public static function fmt(?CarbonInterface $date): string
    {
        return $date ? $date->translatedFormat('j M Y') : '—';
    }
}
