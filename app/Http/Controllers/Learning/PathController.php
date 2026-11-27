<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\SkillArea;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\PathProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Learning paths: an ordered set of courses that is assigned, tracked and certified as one. */
class PathController extends Controller
{
    /* ---------------------------------------------------------- learners */

    /** Learners browse and join paths inside My learning; this old address leads there. */
    public function index(): RedirectResponse
    {
        return redirect()->route('enrolled_courses', ['tab' => 'paths']);
    }

    /**
     * The paths a learner may see (published, for their company and for everybody) with their own record and the number of courses.
     * Managing paths (all of them, drafts included) is in Manage > L&D.
     *
     * @return array{paths: Collection<int, LearningPath>, items: Collection<int|string, LearningItem>, records: Collection<int|string, LearningRecord>, counts: Collection<int|string, int>}
     */
    public static function catalogue(User $user): array
    {
        $paths = LearningPath::query()->where('status', 'published')->whereIn('company', array_filter([$user->company_name, 'all']))->orderBy('title')->get();
        $items = LearningItem::where('type', LearningItem::TYPE_PATH)->whereIn('source_id', $paths->pluck('id'))->get()->keyBy('source_id');
        $records = LearningRecord::where('user_id', $user->id)->whereIn('learning_item_id', $items->pluck('id'))->get()->keyBy('learning_item_id');
        $counts = LearningPathCourse::whereIn('learning_path_id', $paths->pluck('id'))->selectRaw('learning_path_id, count(*) as n')->groupBy('learning_path_id')->pluck('n', 'learning_path_id');

        return compact('paths', 'items', 'records', 'counts');
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $path = LearningPath::findOrFail($id);
        abort_unless($user->can('courses.approve') || ($path->status === 'published' && in_array($path->company, array_filter([$user->company_name, 'all']), true)), 404);

        $item = $path->item();
        $record = $item ? LearningRecord::where('user_id', $user->id)->where('learning_item_id', $item->id)->first() : null;
        $steps = $path->steps();
        $stepItems = LearningItem::whereIn('id', $steps->pluck('learning_item_id'))->get()->keyBy('id');
        $courses = Course::with('author')->whereIn('id', $stepItems->pluck('source_id'))->get()->keyBy('id');
        $stepRecords = LearningRecord::where('user_id', $user->id)->whereIn('learning_item_id', $steps->pluck('learning_item_id'))->get()->keyBy('learning_item_id');

        return view('themes.summit.paths.show', compact('path', 'record', 'steps', 'stepItems', 'courses', 'stepRecords'));
    }

    /** Join a path on your own: enrols you in its courses. */
    public function start(int $id, AssignmentService $service, PathProgress $progress): RedirectResponse
    {
        $user = Auth::user();
        $path = LearningPath::where('status', 'published')->whereIn('company', array_filter([$user->company_name, 'all']))->findOrFail($id);
        $item = $path->item();
        abort_if($item === null, 404);

        $assignment = $service->assign($item, 'user', (string) $user->id, null, [], null, false, false);
        $assignment->delete();   // self-enrolment is not an obligation: keep the records, drop the rule
        LearningRecord::where('user_id', $user->id)->whereIn('learning_item_id', array_merge([$item->id], $path->steps()->pluck('learning_item_id')->all()))->update(['assignment_id' => null]);
        $progress->refresh($user, $path);

        return redirect()->route('paths.show', $path->id);
    }

    /* ----------------------------------------------------------- L&D admin */

    public function manage()
    {
        return view('themes.summit.paths.manage', [
            'paths' => LearningPath::withCount([])->orderBy('title')->get(),
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $path = LearningPath::create($request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'company' => ['required', 'string', 'max:50'],
        ]) + ['status' => 'draft', 'user_id' => Auth::id()]);

        return redirect()->route('learning.paths.edit', $path->id);
    }

    public function edit(int $id)
    {
        $path = LearningPath::findOrFail($id);
        $steps = $path->steps();
        $stepItems = LearningItem::whereIn('id', $steps->pluck('learning_item_id'))->get()->keyBy('id');

        return view('themes.summit.paths.edit', [
            'path' => $path,
            'skillAreas' => SkillArea::where('active', true)->orderBy('position')->get(),
            'tagged' => $path->skillAreas()->pluck('skill_areas.id')->all(),
            'steps' => $steps,
            'stepItems' => $stepItems,
            'available' => LearningItem::where('type', LearningItem::TYPE_COURSE)->where('status', 'published')->whereNotIn('id', $steps->pluck('learning_item_id'))->orderBy('title')->get(['id', 'title']),
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $path = LearningPath::findOrFail($id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'company' => ['required', 'string', 'max:50'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            // career tags (the career goal finder)
            'level' => ['nullable', Rule::in((array) config('career.levels'))],
            'prepares_for' => ['nullable', 'array'], 'prepares_for.*' => [Rule::in((array) config('career.directions'))],
            'role_families' => ['nullable', 'array'], 'role_families.*' => [Rule::in((array) config('career.families'))],
            'estimated_hours' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'skill_areas' => ['nullable', 'array'], 'skill_areas.*' => ['integer', Rule::exists('skill_areas', 'id')],
        ]);

        $path->update(collect($data)->except('skill_areas')->all() + ['prepares_for' => array_values($data['prepares_for'] ?? []) ?: null, 'role_families' => array_values($data['role_families'] ?? []) ?: null]);
        if ($request->has('career_tags')) {
            $path->skillAreas()->sync($data['skill_areas'] ?? []);   // the tag boxes were on the form: an empty selection clears them
        }

        return back()->with('success', __('ui.org.saved'));
    }

    public function addCourse(Request $request, int $id): RedirectResponse
    {
        $path = LearningPath::findOrFail($id);
        $data = $request->validate(['learning_item_id' => ['required', Rule::exists('learning_items', 'id')->where('type', LearningItem::TYPE_COURSE)]]);

        LearningPathCourse::firstOrCreate(
            ['learning_path_id' => $path->id, 'learning_item_id' => $data['learning_item_id']],
            ['position' => (int) LearningPathCourse::where('learning_path_id', $path->id)->max('position') + 1],
        );

        return back();
    }

    public function removeCourse(int $id, int $stepId): RedirectResponse
    {
        LearningPathCourse::where('learning_path_id', $id)->whereKey($stepId)->delete();
        $this->renumber($id);

        return back();
    }

    public function moveCourse(int $id, int $stepId, int $direction): RedirectResponse
    {
        $ids = LearningPathCourse::where('learning_path_id', $id)->orderBy('position')->pluck('id')->all();
        $i = array_search($stepId, $ids, true);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);
        if ($i !== false && $j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $stepKey) {
                LearningPathCourse::whereKey($stepKey)->update(['position' => $pos + 1]);
            }
        }

        return back();
    }

    public function destroy(int $id): RedirectResponse
    {
        LearningPath::findOrFail($id)->delete();

        return redirect()->route('learning.paths');
    }

    private function renumber(int $pathId): void
    {
        foreach (LearningPathCourse::where('learning_path_id', $pathId)->orderBy('position')->pluck('id') as $pos => $stepKey) {
            LearningPathCourse::whereKey($stepKey)->update(['position' => $pos + 1]);
        }
    }
}
