<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\TrainingParticipant;
use App\Services\Training\TrainingReports;
use App\Support\TableSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The session reports for L&D (sessions.manage): one page per report, filters, CSV export. */
class ReportController extends Controller
{
    public function show(Request $request, TrainingReports $reports, string $type = 'overview')
    {
        abort_unless(in_array($type, TrainingReports::TYPES, true), 404);
        $filters = TrainingReports::filters($request->query());
        $report = $reports->build($type, $filters);

        if ($request->query('format') === 'csv' && $type !== 'overview') {
            return $this->csv($type, $report);
        }

        $rows = empty($report['rows']) ? null : TableSearch::collection($report['rows'], $request, fn (array $row) => implode(' ', array_map(fn ($c) => (string) $c, $row)));

        return view('themes.summit.sessions.reports', [
            'rows' => $rows,
            'type' => $type, 'report' => $report, 'filters' => $filters,
            'types' => TrainingReports::TYPES,
            'years' => range(now()->year + 1, max(2020, now()->year - 6)),
            'focuses' => SessionAdminController::FOCUS,
            'companies' => TrainingParticipant::whereNotNull('company')->distinct()->orderBy('company')->pluck('company'),
        ]);
    }

    /** @param array{columns: list<string>, rows: list<list<mixed>>} $report */
    private function csv(string $type, array $report): StreamedResponse
    {
        $label = fn (string $col) => Lang::has('ui.sessions.rc_'.$col) ? __('ui.sessions.rc_'.$col) : $col;

        return response()->streamDownload(function () use ($report, $label) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_map($label, $report['columns']));
            foreach ($report['rows'] as $row) {
                // a leading = + - @ would be run as a formula by a spreadsheet
                fputcsv($out, array_map(fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, 'sessions-'.$type.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
