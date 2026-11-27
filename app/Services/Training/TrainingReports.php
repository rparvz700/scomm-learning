<?php

namespace App\Services\Training;

use App\Models\Department;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingKpi;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\Training\TrainingSurveySubmission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The session reports: completion, survey, training, impact and department, plus the overview. Each report is
 * {title, columns, rows, tiles}; the same data feeds the page and the CSV export. Read only.
 *
 * Filters: year (default this year), month, focus, company (the company recorded on the participant).
 */
class TrainingReports
{
    public const TYPES = ['overview', 'completion', 'survey', 'training', 'impact', 'department'];

    /** @var array{year: int, month: int|null, focus: string|null, company: string|null} */
    private array $filters = ['year' => 0, 'month' => null, 'focus' => null, 'company' => null];

    /**
     * @param  array<string, mixed>  $input
     * @return array{year: int, month: int|null, focus: string|null, company: string|null}
     */
    public static function filters(array $input): array
    {
        $month = (int) ($input['month'] ?? 0);

        return [
            'year' => max(2000, min(2100, (int) ($input['year'] ?? now()->year))),
            'month' => $month >= 1 && $month <= 12 ? $month : null,
            'focus' => filled($input['focus'] ?? null) ? (string) $input['focus'] : null,
            'company' => filled($input['company'] ?? null) ? (string) $input['company'] : null,
        ];
    }

    /**
     * @param  array{year: int, month: int|null, focus: string|null, company: string|null}  $filters
     * @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>, months?: array<int, int>, focus_index?: array<string, float>}
     */
    public function build(string $type, array $filters): array
    {
        $this->filters = $filters;

        return match ($type) {
            'completion' => $this->completion(),
            'survey' => $this->survey(),
            'training' => $this->training(),
            'impact' => $this->impact(),
            'department' => $this->department(),
            default => $this->overview(),
        };
    }

    /** Sessions in the filter window. @return Collection<int, TrainingSession> */
    private function sessions(): Collection
    {
        $f = $this->filters;

        return TrainingSession::where('status', 'published')
            ->whereYear('starts_at', $f['year'])
            ->when($f['month'], fn ($q) => $q->whereMonth('starts_at', $f['month']))
            ->when($f['focus'], fn ($q) => $q->where('focus', $f['focus']))
            ->orderBy('starts_at')->get();
    }

    /** Participants per session, honouring the company filter. @return Collection<int, Collection<int, TrainingParticipant>> */
    private function participants(Collection $sessions): Collection
    {
        return TrainingParticipant::whereIn('session_id', $sessions->pluck('id'))
            ->when($this->filters['company'], fn ($q, $company) => $q->where('company', $company))->get()->groupBy('session_id');
    }

    private static function pct(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round($part * 100 / $whole) : 0;
    }

    private static function avg(Collection $values): ?float
    {
        return $values->isEmpty() ? null : round((float) $values->avg(), 2);
    }

    /** @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>} */
    private function completion(): array
    {
        $sessions = $this->sessions();
        $people = $this->participants($sessions);
        $items = LearningItem::where('type', 'session')->whereIn('source_id', $sessions->pluck('id'))->pluck('id', 'source_id');
        $records = LearningRecord::whereIn('learning_item_id', $items->values())->get()->groupBy('learning_item_id');

        $rows = [];
        $totals = ['participants' => 0, 'completed' => 0];
        foreach ($sessions as $session) {
            $ids = ($people[$session->id] ?? collect())->pluck('user_id');
            $mine = ($records[$items[$session->id] ?? 0] ?? collect())->whereIn('user_id', $ids);
            $done = $mine->where('status', LearningRecord::COMPLETED)->count();
            $totals['participants'] += $ids->count();
            $totals['completed'] += $done;
            $rows[] = [$session->title, $session->starts_at?->toDateString(), $session->focus, $ids->count(), $done, $mine->where('status', LearningRecord::IN_PROGRESS)->count(), max(0, $ids->count() - $done - $mine->where('status', LearningRecord::IN_PROGRESS)->count()), self::pct($done, $ids->count()).'%'];
        }

        return [
            'title' => 'completion', 'columns' => ['session', 'date', 'focus', 'participants', 'completed', 'in_progress', 'not_started', 'rate'], 'rows' => $rows,
            'tiles' => [['label' => 'sessions', 'value' => (string) $sessions->count()], ['label' => 'participants', 'value' => (string) $totals['participants']], ['label' => 'completed', 'value' => (string) $totals['completed']], ['label' => 'rate', 'value' => self::pct($totals['completed'], $totals['participants']).'%']],
        ];
    }

    /** @return array{0: Collection<array-key, Collection<int, TrainingSurveySubmission>>, 1: Collection<array-key, Collection<int, TrainingSurveySubmission>>} participant and manager submissions by session */
    private function submissions(Collection $sessions): array
    {
        $all = TrainingSurveySubmission::whereIn('session_id', $sessions->pluck('id'))->get()->toBase();

        return [$all->where('audience', 'participant')->groupBy('session_id'), $all->where('audience', 'manager')->groupBy('session_id')];
    }

    /** @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>} */
    private function survey(): array
    {
        $sessions = $this->sessions();
        $people = $this->participants($sessions);
        [$byP, $byM] = $this->submissions($sessions);

        $rows = [];
        $sent = $expected = 0;
        foreach ($sessions as $session) {
            $ids = ($people[$session->id] ?? collect())->pluck('user_id');
            $mine = ($byP[$session->id] ?? collect())->whereIn('user_id', $ids);
            $submitted = $mine->where('status', TrainingSurveySubmission::SUBMITTED);
            $notAttended = $mine->where('status', TrainingSurveySubmission::NOT_ATTENDED)->count();
            $managers = ($byM[$session->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED);
            $sent += $submitted->count() + $notAttended;
            $expected += $ids->count();
            $rows[] = [$session->title, $session->starts_at?->toDateString(), $session->focus, $ids->count(), $submitted->count(), $notAttended, max(0, $ids->count() - $submitted->count() - $notAttended), self::pct($submitted->count() + $notAttended, $ids->count()).'%', self::avg($submitted->pluck('average_index')), $managers->count(), self::avg($managers->pluck('average_index'))];
        }

        return [
            'title' => 'survey', 'columns' => ['session', 'date', 'focus', 'participants', 'sent', 'did_not_attend', 'waiting', 'response_rate', 'participant_index', 'manager_surveys', 'manager_index'], 'rows' => $rows,
            'tiles' => [['label' => 'sessions', 'value' => (string) $sessions->count()], ['label' => 'expected', 'value' => (string) $expected], ['label' => 'answered', 'value' => (string) $sent], ['label' => 'response_rate', 'value' => self::pct($sent, $expected).'%']],
        ];
    }

    /** Per session: the participant index beside the manager index, and the gap between them. @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>} */
    private function training(): array
    {
        $sessions = $this->sessions();
        [$byP, $byM] = $this->submissions($sessions);
        $kpis = TrainingKpi::orderBy('name')->get();

        $rows = [];
        $pAll = collect();
        $mAll = collect();
        foreach ($sessions as $session) {
            $p = ($byP[$session->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED);
            $m = ($byM[$session->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED);
            $pIndex = self::avg($p->pluck('average_index'));
            $mIndex = self::avg($m->pluck('average_index'));
            $pAll = $pAll->merge($p->pluck('average_index'));
            $mAll = $mAll->merge($m->pluck('average_index'));
            $row = [$session->title, $session->starts_at?->toDateString(), $session->focus, $session->trainer_name, $p->count(), $pIndex, $m->count(), $mIndex, $pIndex !== null && $mIndex !== null ? round($mIndex - $pIndex, 2) : null];
            foreach ($kpis as $kpi) {
                $row[] = self::avg($p->map(fn ($s) => ((array) $s->kpi_scores)[$kpi->id] ?? null)->filter(fn ($v) => $v !== null)->values());
            }
            $rows[] = $row;
        }

        return [
            'title' => 'training', 'columns' => array_merge(['session', 'date', 'focus', 'trainer', 'participant_surveys', 'participant_index', 'manager_surveys', 'manager_index', 'gap'], $kpis->pluck('name')->all()), 'rows' => $rows,
            'tiles' => [['label' => 'sessions', 'value' => (string) $sessions->count()], ['label' => 'participant_index', 'value' => (string) (self::avg($pAll) ?? '—')], ['label' => 'manager_index', 'value' => (string) (self::avg($mAll) ?? '—')]],
        ];
    }

    /** By month and focus: how many sessions and what the two indexes say. @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>} */
    private function impact(): array
    {
        $sessions = $this->sessions();
        [$byP, $byM] = $this->submissions($sessions);

        $groups = $sessions->groupBy(fn (TrainingSession $s) => $s->starts_at?->format('Y-m').'|'.($s->focus ?: ''));
        $rows = [];
        foreach ($groups->sortKeys() as $key => $group) {
            [$month, $focus] = explode('|', $key, 2);
            $p = $group->flatMap(fn ($s) => ($byP[$s->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED));
            $m = $group->flatMap(fn ($s) => ($byM[$s->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED));
            $pi = self::avg($p->pluck('average_index'));
            $mi = self::avg($m->pluck('average_index'));
            $rows[] = [$month, $focus, $group->count(), $p->count(), $pi, $m->count(), $mi, $pi !== null && $mi !== null ? round($mi - $pi, 2) : null];
        }

        return [
            'title' => 'impact', 'columns' => ['month', 'focus', 'sessions', 'participant_surveys', 'participant_index', 'manager_surveys', 'manager_index', 'gap'], 'rows' => $rows,
            'tiles' => [['label' => 'sessions', 'value' => (string) $sessions->count()]],
        ];
    }

    /** @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>} */
    private function department(): array
    {
        $sessions = $this->sessions();
        $people = $this->participants($sessions)->flatten(1);
        $users = User::whereIn('id', $people->pluck('user_id')->unique())->get(['id', 'department_id'])->keyBy('id');
        $names = Department::pluck('name', 'id');
        $items = LearningItem::where('type', 'session')->whereIn('source_id', $sessions->pluck('id'))->pluck('source_id', 'id');
        $done = LearningRecord::whereIn('learning_item_id', $items->keys())->where('status', LearningRecord::COMPLETED)->get()->map(fn ($r) => $items[$r->learning_item_id].'-'.$r->user_id)->flip();
        $surveys = TrainingSurveySubmission::whereIn('session_id', $sessions->pluck('id'))->where('audience', 'participant')->where('status', TrainingSurveySubmission::SUBMITTED)->get()->groupBy(fn ($s) => $s->session_id.'-'.$s->user_id);

        /** @var array<string, array{people: array<int, bool>, participants: int, completed: int, indexes: list<float>}> $groups */
        $groups = [];
        foreach ($people as $p) {
            $dept = $names[$users[$p->user_id]->department_id ?? 0] ?? '—';
            $g = $groups[$dept] ?? ['people' => [], 'participants' => 0, 'completed' => 0, 'indexes' => []];
            $g['participants']++;
            $g['people'][$p->user_id] = true;
            $g['completed'] += $done->has($p->session_id.'-'.$p->user_id) ? 1 : 0;
            foreach (($surveys[$p->session_id.'-'.$p->user_id] ?? collect())->pluck('average_index') as $index) {
                $g['indexes'][] = (float) $index;
            }
            $groups[$dept] = $g;
        }
        ksort($groups);
        $rows = [];
        foreach ($groups as $dept => $g) {
            $rows[] = [$dept, count($g['people']), $g['participants'], $g['completed'], self::pct($g['completed'], $g['participants']).'%', count($g['indexes']), self::avg(collect($g['indexes']))];
        }

        return [
            'title' => 'department', 'columns' => ['department', 'people', 'seats', 'completed', 'rate', 'surveys', 'index'], 'rows' => $rows,
            'tiles' => [['label' => 'departments', 'value' => (string) count($rows)], ['label' => 'seats', 'value' => (string) $people->count()]],
        ];
    }

    /** @return array{title: string, columns: list<string>, rows: list<list<string|int|float|null>>, tiles: list<array{label: string, value: string}>, months: array<int, int>, focus_index: array<string, float>} */
    private function overview(): array
    {
        $sessions = $this->sessions();
        $people = $this->participants($sessions);
        $seats = $people->flatten(1)->count();

        // attendance: attended person-days against the person-days that were expected
        $days = TrainingSessionDay::whereIn('session_id', $sessions->pluck('id'))->get()->groupBy('session_id');
        $expected = 0;
        foreach ($sessions as $session) {
            $expected += ($days[$session->id] ?? collect())->count() * ($people[$session->id] ?? collect())->count();
        }
        $attended = TrainingAttendance::whereIn('session_day_id', $days->flatten(1)->pluck('id'))
            ->whereIn('user_id', $people->flatten(1)->pluck('user_id')->unique())->count();

        $survey = $this->survey();
        $training = $this->training();

        $months = array_fill(1, 12, 0);
        foreach ($sessions as $session) {
            $months[(int) $session->starts_at?->month] = ($months[(int) $session->starts_at?->month] ?? 0) + 1;
        }
        unset($months[0]);

        [$byP] = $this->submissions($sessions);
        $byFocus = [];
        foreach ($sessions as $session) {
            foreach (($byP[$session->id] ?? collect())->where('status', TrainingSurveySubmission::SUBMITTED) as $row) {
                $byFocus[$session->focus ?: '—'][] = (float) $row->average_index;
            }
        }
        ksort($byFocus);

        return [
            'title' => 'overview', 'columns' => [], 'rows' => [],
            'tiles' => [
                ['label' => 'sessions', 'value' => (string) $sessions->count()], ['label' => 'seats', 'value' => (string) $seats],
                ['label' => 'attendance_rate', 'value' => self::pct($attended, $expected).'%'], ['label' => 'response_rate', 'value' => $survey['tiles'][3]['value']],
                ['label' => 'participant_index', 'value' => $training['tiles'][1]['value']], ['label' => 'manager_index', 'value' => $training['tiles'][2]['value']],
            ],
            'months' => $months,
            'focus_index' => array_map(fn (array $v) => round(array_sum($v) / count($v), 2), $byFocus),
        ];
    }
}
