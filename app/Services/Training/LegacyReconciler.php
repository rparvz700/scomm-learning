<?php

namespace App\Services\Training;

use App\Models\Training\TrainingSurveyQuestion;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Compares the old application's data with what the portal holds, id by id (training_* tables carry the old ids in legacy_id).
 * "Must be complete" tables (sessions, days, trainers, KPIs, questions) fail when anything is missing; the people-dependent ones
 * (participants, attendance, surveys) can legitimately miss rows for people who have no portal account, so those are reported.
 */
class LegacyReconciler
{
    /** old table => [portal table, must be complete] */
    private const TABLES = [
        'trainers' => ['training_trainers', true], 'trainings' => ['training_sessions', true], 'training_days' => ['training_session_days', true],
        'kpis' => ['training_kpis', true], 'survey_questions' => ['training_survey_questions', true],
        'trainees' => ['training_session_participants', false], 'training_attendances' => ['training_session_attendance', false],
        'submissions' => ['training_survey_submissions', false], 'responses' => ['training_survey_answers', false],
    ];

    public function __construct(private readonly Connection $legacy) {}

    /**
     * @return array{rows: list<array{table: string, legacy: int, portal: int, missing: int, ok: bool}>, index_mismatches: int, ok: bool}
     */
    public function run(): array
    {
        $rows = [];
        $ok = true;
        foreach (self::TABLES as $old => [$new, $complete]) {
            $legacyIds = $this->legacy->table($old)->pluck('id')->map(fn ($id) => (int) $id);
            $portalIds = DB::table($new)->whereNotNull('legacy_id')->pluck('legacy_id')->map(fn ($id) => (int) $id)->flip();
            $missing = $legacyIds->reject(fn ($id) => $portalIds->has($id))->count();
            $rowOk = ! $complete || $missing === 0;
            $ok = $ok && $rowOk;
            $rows[] = ['table' => $old, 'legacy' => $legacyIds->count(), 'portal' => $portalIds->count(), 'missing' => $missing, 'ok' => $rowOk];
        }

        $mismatches = $this->indexMismatches();

        return ['rows' => $rows, 'index_mismatches' => $mismatches, 'ok' => $ok && $mismatches === 0];
    }

    /** Submitted surveys whose stored index differs from the one recomputed from the answers (more than rounding). */
    private function indexMismatches(): int
    {
        $surveys = app(SurveyService::class);
        $mismatches = 0;

        foreach (DB::table('training_survey_submissions')->where('status', 'submitted')->whereNotNull('legacy_id')->whereNotNull('average_index')->orderBy('id')->cursor() as $row) {
            $answers = DB::table('training_survey_answers')->where('submission_id', $row->id)->pluck('answer', 'question_id')->map(fn ($a) => (int) $a)->all();
            if (! $answers) {
                continue;
            }
            $questions = TrainingSurveyQuestion::whereIn('id', array_keys($answers))->get();
            [, $index] = $surveys->score($questions, $answers);
            if (abs($index - (float) $row->average_index) > 0.011) {
                $mismatches++;
            }
        }

        return $mismatches;
    }
}
