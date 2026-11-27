<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingMailExclusion;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingTrainer;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports the data of the former training-survey application (trainings, days, trainees, attendance, trainers, KPIs, questions,
 * survey submissions and answers) into the Training module. Safe to run again: everything is keyed on the old ids (legacy_id).
 * People are matched to portal accounts by e-mail; nobody is created and no password is ever read.
 */
class LegacyImporter
{
    private const COMPANIES = [1 => 'scomm', 2 => 'stl', 3 => 'ezone'];

    private const SURVEY_STATUS = [0 => 'pending', 1 => 'submitted', 2 => 'not_attended'];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var array<string, list<string>> */
    private array $issues = [];

    /** @var array<string, int> portal user id by lower-cased e-mail */
    private array $portal = [];

    /** @var array<int, string> lower-cased e-mail by legacy user id */
    private array $legacyEmail = [];

    public function __construct(private readonly Connection $legacy) {}

    /**
     * @return array{counts: array<string, int>, issues: array<string, list<string>>, dry_run: bool}
     */
    public function run(bool $dryRun = false): array
    {
        $this->counts = [];
        $this->issues = [];
        $this->portal = User::query()->pluck('id', 'email')->mapWithKeys(fn ($id, $email) => [self::email($email) => (int) $id])->all();
        $this->legacyEmail = $this->legacy->table('users')->pluck('email', 'id')->map(fn ($email) => self::email($email))->all();

        DB::beginTransaction();
        try {
            $trainers = $this->trainers();
            $sessions = $this->sessions($trainers);
            $days = $this->days($sessions);
            $participants = $this->participants($sessions);
            $this->attendance($sessions, $days);
            $this->syncRecords($participants);
            $this->survey($sessions);
            $this->exclusions();
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ['counts' => $this->counts, 'issues' => $this->issues, 'dry_run' => $dryRun];
    }

    public static function email(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    private function count(string $key, int $by = 1): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + $by;
    }

    private function issue(string $key, string $detail): void
    {
        $this->issues[$key][] = $detail;
    }

    /** A MySQL zero date or empty value is "no date". */
    private static function date(?string $value, bool $time = false): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000-00-00') ? null : $value;
    }

    /** @return array<int, int> new trainer id by legacy id */
    private function trainers(): array
    {
        $map = [];
        foreach ($this->legacy->table('trainers')->orderBy('id')->get() as $row) {
            $email = self::email($row->email);
            $trainer = TrainingTrainer::updateOrCreate(['legacy_id' => $row->id], [
                'name' => $row->name, 'email' => $email ?: null, 'institute' => $row->institute,
                'type' => Str::lower((string) $row->type) === 'internal' ? 'internal' : 'external',
                'user_id' => $this->portal[$email] ?? null, 'active' => (bool) $row->status,
            ]);
            $map[(int) $row->id] = $trainer->id;
            $this->count('trainers');
        }

        return $map;
    }

    /** @param array<int, int> $trainers @return array<int, TrainingSession> by legacy id */
    private function sessions(array $trainers): array
    {
        $map = [];
        foreach ($this->legacy->table('trainings')->orderBy('id')->get() as $row) {
            $windows = [self::date($row->survey_start_date), self::date($row->survey_expiry_date), self::date($row->survey_start_date_supervisor), self::date($row->survey_expiry_date_supervisor)];
            if (in_array(null, $windows, true)) {
                $this->issue('trainings without a complete survey window', "#{$row->id} {$row->name}");
            }
            $session = TrainingSession::updateOrCreate(['legacy_id' => $row->id], [
                'title' => $row->name, 'batch_no' => $row->batch_no, 'mode' => $row->mode, 'location' => $row->location, 'focus' => $row->category,
                'description' => $row->description, 'outline' => $row->outline, 'summary' => $row->summary,
                'trainer_id' => $trainers[(int) $row->trainer_id] ?? null, 'trainer_name' => $row->trainer,
                'starts_at' => self::date($row->start_date_time), 'ends_at' => self::date($row->end_date_time), 'status' => 'published',
                'survey_start' => $windows[0], 'survey_expiry' => $windows[1], 'manager_survey_start' => $windows[2], 'manager_survey_expiry' => $windows[3],
                'attendance_pin' => $row->attendance_pin, 'pin_generated_at' => self::date($row->pin_generated_at), 'pin_expiry_minutes' => $row->pin_expiry,
            ]);
            $map[(int) $row->id] = $session;
            $this->count('sessions');
        }

        return $map;
    }

    /** @param array<int, TrainingSession> $sessions @return array<int, TrainingSessionDay> by legacy id */
    private function days(array $sessions): array
    {
        $map = [];
        foreach ($this->legacy->table('training_days')->orderBy('id')->get() as $row) {
            $session = $sessions[(int) $row->training_id] ?? null;
            if (! $session || ! self::date($row->date)) {
                $this->issue('days skipped', "day #{$row->id} (training #{$row->training_id})");

                continue;
            }
            $map[(int) $row->id] = TrainingSessionDay::updateOrCreate(['legacy_id' => $row->id], [
                'session_id' => $session->id, 'date' => $row->date, 'starts_at' => $row->start_time, 'ends_at' => $row->end_time,
            ]);
            $this->count('days');
        }
        foreach ($sessions as $legacyId => $session) {
            if (! collect($map)->contains(fn ($day) => $day->session_id === $session->id)) {
                $this->count('sessions without day rows (left as they are)');
            }
        }

        return $map;
    }

    /** @param array<int, TrainingSession> $sessions @return list<array{0: TrainingSession, 1: int}> */
    private function participants(array $sessions): array
    {
        $done = [];
        foreach ($this->legacy->table('trainees')->orderBy('id')->get() as $row) {
            $session = $sessions[(int) $row->training_id] ?? null;
            $userId = $this->portal[self::email($row->trainee_email)] ?? null;
            if (! $session || ! $userId) {
                $this->issue('participants without a portal account', trim((string) $row->trainee_email)." (training #{$row->training_id})");
                $this->count('participants skipped');

                continue;
            }
            if (isset($done[$session->id.'-'.$userId])) {
                $this->count('participants duplicated in the old data');

                continue;
            }
            TrainingParticipant::updateOrCreate(['session_id' => $session->id, 'user_id' => $userId], [
                'company' => self::COMPANIES[(int) $row->company] ?? null, 'source' => 'import', 'legacy_id' => $row->id,
            ]);
            $done[$session->id.'-'.$userId] = [$session, $userId];
            $this->count('participants');
        }

        return array_values($done);
    }

    /**
     * @param  array<int, TrainingSession>  $sessions
     * @param  array<int, TrainingSessionDay>  $days
     */
    private function attendance(array $sessions, array $days): void
    {
        foreach ($this->legacy->table('training_attendances')->orderBy('id')->get() as $row) {
            $day = $days[(int) $row->training_days_id] ?? null;
            $userId = $this->portal[$this->legacyEmail[(int) $row->trainee_id] ?? ''] ?? null;
            if (! $day || ! $userId) {
                $this->issue('attendance rows skipped', "row #{$row->id}");

                continue;
            }
            $session = $sessions[(int) $row->training_id] ?? null;
            TrainingAttendance::updateOrCreate(['session_day_id' => $day->id, 'user_id' => $userId], [
                'method' => $session?->attendance_pin ? 'pin' : 'manual', 'marked_at' => $row->created_at, 'legacy_id' => $row->id,
                'marked_by' => $row->created_by ? ($this->portal[$this->legacyEmail[(int) $row->created_by] ?? ''] ?? null) : null,
            ]);
            $this->count('attendance');
        }
    }

    /** @param list<array{0: TrainingSession, 1: int}> $participants */
    private function syncRecords(array $participants): void
    {
        foreach ($participants as [$session, $userId]) {
            $session->syncRecord($userId);
            $this->count('learning records');
        }
    }

    /** The managers who asked not to get the monthly e-mail. */
    private function exclusions(): void
    {
        if (! $this->legacy->getSchemaBuilder()->hasTable('hod_email_exclusions')) {
            return;
        }
        foreach ($this->legacy->table('hod_email_exclusions')->orderBy('id')->get() as $row) {
            TrainingMailExclusion::updateOrCreate(['email' => self::email($row->email)], ['name' => $row->name, 'reason' => $row->reason, 'active' => (bool) $row->is_active, 'legacy_id' => $row->id]);
            $this->count('e-mail exclusions');
        }
    }

    /** @param array<int, TrainingSession> $sessions */
    private function survey(array $sessions): void
    {
        $kpis = [];
        foreach ($this->legacy->table('kpis')->orderBy('id')->get() as $row) {
            $kpis[(int) $row->id] = DB::table('training_kpis')->where('legacy_id', $row->id)->value('id')
                ?? DB::table('training_kpis')->insertGetId(['legacy_id' => $row->id, 'name' => $row->name, 'description' => $row->description, 'weight' => $row->weight, 'created_at' => now(), 'updated_at' => now()]);
            $this->count('kpis');
        }

        $questions = [];
        foreach ($this->legacy->table('survey_questions')->orderBy('id')->get() as $row) {
            $attributes = ['kpi_id' => $kpis[(int) $row->kpi_id] ?? 0, 'focus' => $row->training_category, 'audience' => $row->for_whom === 'hod' ? 'manager' : 'participant', 'question' => $row->question];
            $id = DB::table('training_survey_questions')->where('legacy_id', $row->id)->value('id');
            if ($id) {
                DB::table('training_survey_questions')->where('id', $id)->update($attributes + ['updated_at' => now()]);
            } else {
                $id = DB::table('training_survey_questions')->insertGetId($attributes + ['legacy_id' => $row->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            $questions[(int) $row->id] = (int) $id;
            $this->count('survey questions');
        }

        $submissions = [];
        $seen = [];
        foreach ($this->legacy->table('submissions')->orderBy('id')->get() as $row) {
            $session = $sessions[(int) $row->training_id] ?? null;
            $email = self::email($row->user_email);
            $audience = $row->role === 'supervisor' ? 'manager' : 'participant';
            $status = self::SURVEY_STATUS[(int) $row->status_flag] ?? 'pending';
            if (! $session || $email === '') {
                $this->issue('survey submissions skipped', "submission #{$row->id}");

                continue;
            }
            $key = $session->id.'|'.$email.'|'.$audience;
            if (isset($seen[$key])) {
                $this->count('survey submissions duplicated in the old data');

                continue;
            }
            $seen[$key] = true;
            if (! isset($this->portal[$email])) {
                $this->issue('survey takers without a portal account', "{$email} (training #{$row->training_id})");
            }
            $attributes = [
                'session_id' => $session->id, 'user_id' => $this->portal[$email] ?? null, 'email' => $email, 'audience' => $audience, 'status' => $status,
                'submitted_at' => self::date($row->submission_date_time), 'average_index' => $row->average_index, 'kpi_scores' => $row->kpis,
                'open_text' => $row->open_text, 'mail_sent_at' => self::date($row->mail_sent_at),
            ];
            $id = DB::table('training_survey_submissions')->where('legacy_id', $row->id)->value('id');
            if ($id) {
                DB::table('training_survey_submissions')->where('id', $id)->update($attributes + ['updated_at' => now()]);
            } else {
                $id = DB::table('training_survey_submissions')->insertGetId($attributes + ['legacy_id' => $row->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            $submissions[(int) $row->id] = (int) $id;
            $this->count("survey submissions ({$audience}, {$status})");
        }

        $answered = [];
        foreach ($this->legacy->table('responses')->orderBy('id')->get() as $row) {
            $submission = $submissions[(int) $row->submission_id] ?? null;
            $question = $questions[(int) $row->question_id] ?? null;
            if (! $submission || ! $question) {
                $this->issue('survey answers skipped', "answer #{$row->id}");

                continue;
            }
            if (isset($answered[$submission.'|'.$question])) {
                $this->count('survey answers duplicated in the old data (last one kept)');
            } else {
                $this->count('survey answers');
            }
            $answered[$submission.'|'.$question] = true;
            DB::table('training_survey_answers')->updateOrInsert(['submission_id' => $submission, 'question_id' => $question], [
                'answer' => $row->answer, 'legacy_id' => $row->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
