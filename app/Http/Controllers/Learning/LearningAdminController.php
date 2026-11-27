<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Models\CareerGoal;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LearningAssignment;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningRecord;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\AssignmentService;
use App\Services\ComplianceReport;
use App\Support\TableSearch;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** L&D screens: assign learning, compliance figures, and a manager's team view. */
class LearningAdminController extends Controller
{
    public function assignments(Request $request)
    {
        // a path becomes assignable through its learning item; repair any published path that lost or never got one
        LearningPath::where('status', 'published')->get()->each(fn (LearningPath $path) => $path->item()?->status === 'published' ? null : $path->touchItem());

        return view('themes.summit.learning.assignments', [
            'items' => LearningItem::where('status', 'published')->orderBy('title')->get(['id', 'title', 'type']),
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'designations' => Designation::orderBy('name')->get(['id', 'name']),
            'recent' => TableSearch::paginate(LearningAssignment::with('item:id,title')->latest('id'), $request, ['item.title', 'target_type'], 15),
        ]);
    }

    public function store(Request $request, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'learning_item_id' => ['required', Rule::exists('learning_items', 'id')],
            'target_type' => ['required', Rule::in(['company', 'department', 'designation', 'user'])],
            'target_id' => ['required', 'string', 'max:50'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
            'reminder_days' => ['nullable', 'string', 'max:50', 'regex:/^\d+(\s*,\s*\d+)*$/'],
        ]);

        $targetId = $data['target_id'];
        if ($data['target_type'] === 'user') {
            $user = User::where('email', mb_strtolower($targetId))->first();
            if (! $user) {
                return back()->withErrors(['target_id' => __('ui.learning.unknown_email')])->withInput();
            }
            $targetId = (string) $user->id;
        } elseif ($service->resolveUsers($data['target_type'], $targetId)->isEmpty()) {
            return back()->withErrors(['target_id' => __('ui.learning.nobody')])->withInput();
        }

        $service->assign(
            LearningItem::findOrFail($data['learning_item_id']),
            $data['target_type'],
            $targetId,
            ! empty($data['due_at']) ? Carbon::parse($data['due_at']) : null,
            $this->days($data['reminder_days'] ?? null),
            $request->user(),
        );

        return back()->with('success', __('ui.learning.assigned'));
    }

    /** CSV (or one e-mail per line) of people to assign to. */
    public function import(Request $request, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'learning_item_id' => ['required', Rule::exists('learning_items', 'id')],
            'emails' => ['required_without:file', 'nullable', 'string', 'max:100000'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:1024'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $text = ($data['emails'] ?? '').($request->file('file') ? "\n".file_get_contents($request->file('file')->getRealPath()) : '');
        preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $text, $found);

        $result = $service->assignByEmails(
            LearningItem::findOrFail($data['learning_item_id']),
            $found[0],
            ! empty($data['due_at']) ? Carbon::parse($data['due_at']) : null,
            [7, 1],
            $request->user(),
        );

        $message = __('ui.learning.imported', ['count' => $result['assigned']]);
        if ($result['unknown']) {
            $message .= ' '.__('ui.learning.unknown_list', ['list' => implode(', ', array_slice($result['unknown'], 0, 10))]);
        }

        return back()->with($result['unknown'] ? 'error' : 'success', $message);
    }

    public function destroy(LearningAssignment $assignment): RedirectResponse
    {
        // Removes the rule only: people keep their enrolment and progress.
        LearningRecord::where('assignment_id', $assignment->id)->update(['assignment_id' => null]);
        $assignment->delete();

        return back()->with('success', __('ui.org.deleted'));
    }

    public function compliance(Request $request, ComplianceReport $report)
    {
        $scope = $this->scope($request, $report);
        $summary = TableSearch::collection($report->summary($scope), $request, fn (array $row) => (string) $row['item']->title);

        if ($request->filled('item') && $request->get('format') === 'csv') {
            return $this->csv(LearningItem::findOrFail($request->integer('item')), $report->people(LearningItem::findOrFail($request->integer('item')), $scope));
        }

        return view('themes.summit.learning.compliance', [
            'summary' => $summary,
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'selected' => $request->filled('item') ? LearningItem::find($request->integer('item')) : null,
            'people' => $request->filled('item') ? TableSearch::collection($report->people(LearningItem::findOrFail($request->integer('item')), $scope), $request, fn (array $p) => implode(' ', [$p['name'], $p['email'], $p['employee_id'], $p['company'], $p['department'], $p['designation']]), 25, 'pq', 'pp') : collect(),
        ]);
    }

    public function team(Request $request, ComplianceReport $report)
    {
        $viewer = $request->user();
        $teamIds = User::where('manager_id', $viewer->id)->pluck('id')->all();
        $members = User::with(['department', 'designation'])->whereIn('id', $teamIds)->orderBy('name')->get();
        $records = LearningRecord::whereIn('user_id', $teamIds)->get()->groupBy('user_id');
        $items = LearningItem::whereIn('id', $records->flatten()->pluck('learning_item_id'))->pluck('title', 'id');
        $due = LearningAssignment::whereIn('id', $records->flatten()->pluck('assignment_id')->filter())->pluck('due_at', 'id');

        $points = DB::table('learning_points')->whereIn('user_id', $teamIds)->selectRaw('user_id, sum(points) as p')->groupBy('user_id')->pluck('p', 'user_id');
        $badges = UserBadge::whereIn('user_id', $teamIds)->selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id');

        $goals = CareerGoal::with('path')->where('status', 'active')->where('share_with_manager', true)->whereIn('user_id', $teamIds)->get()->keyBy('user_id');

        return view('themes.summit.learning.team', compact('members', 'records', 'items', 'due', 'points', 'badges', 'goals'));
    }

    /** @return list<int>|null */
    private function scope(Request $request, ComplianceReport $report): ?array
    {
        $ids = $report->scopeFor($request->user());

        $filter = User::query()
            ->when($request->filled('company'), fn ($q) => $q->where('company_name', $request->string('company')))
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->integer('department')));

        if (! $request->filled('company') && ! $request->filled('department')) {
            return $ids;
        }

        $filtered = $filter->pluck('id')->all();

        return $ids === null ? $filtered : array_values(array_intersect($ids, $filtered));
    }

    /** @return list<int> */
    private function days(?string $csv): array
    {
        return $csv === null || $csv === '' ? [7, 1] : array_values(array_unique(array_map('intval', explode(',', $csv))));
    }

    private function csv(LearningItem $item, $rows): StreamedResponse
    {
        $headers = ['employee_id', 'name', 'email', 'company', 'department', 'designation', 'status', 'progress', 'due', 'overdue', 'completed_at'];

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Bangla names correctly
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                // spreadsheet formula injection: a cell must never start with = + - @
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, array_values($row)));
            }
            fclose($out);
        }, 'compliance-'.Str::slug($item->title).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
