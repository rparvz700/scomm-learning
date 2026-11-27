<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Models\CareerGoal;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningRecord;
use App\Models\SkillArea;
use App\Services\CourseTagSuggester;
use App\Support\TableSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** L&D: the skill areas the career finder uses, which paths are tagged, and what people are asking for. */
class CareerAdminController extends Controller
{
    /* ---------------------------------------------------------- skill areas */

    public function skills()
    {
        $areas = SkillArea::orderBy('position')->get();
        $usage = DB::table('learning_path_tags')->selectRaw('skill_area_id, count(*) as n')->groupBy('skill_area_id')->pluck('n', 'skill_area_id');
        $paths = LearningPath::with('skillAreas')->where('status', 'published')->orderBy('title')->get();

        return view('themes.summit.learning.skills', ['areas' => $areas, 'usage' => $usage, 'paths' => $paths]);
    }

    public function storeSkill(Request $request): RedirectResponse
    {
        $data = $request->validate(['name_en' => ['required', 'string', 'max:120'], 'name_bn' => ['nullable', 'string', 'max:120']]);
        $slug = Str::slug($data['name_en']) ?: 'area';
        while (SkillArea::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(3));
        }
        SkillArea::create($data + ['slug' => $slug, 'position' => (int) SkillArea::max('position') + 1, 'active' => true]);

        return back()->with('success', __('ui.org.saved'));
    }

    public function updateSkill(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['name_en' => ['required', 'string', 'max:120'], 'name_bn' => ['nullable', 'string', 'max:120']]);
        SkillArea::findOrFail($id)->update($data);

        return back()->with('success', __('ui.org.saved'));
    }

    public function toggleSkill(int $id): RedirectResponse
    {
        $area = SkillArea::findOrFail($id);
        $area->update(['active' => ! $area->active]);

        return back();
    }

    public function moveSkill(int $id, int $direction): RedirectResponse
    {
        $ids = SkillArea::orderBy('position')->pluck('id')->all();
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);
        if ($i !== false && $j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $key) {
                SkillArea::whereKey($key)->update(['position' => $pos + 1]);
            }
        }

        return back();
    }

    /* ---------------------------------------------------------- course tags */

    /** Tag published courses with skill areas (the finder suggests single courses from these, whether or not they are in a path). */
    public function courseTags(Request $request)
    {
        $courses = TableSearch::paginate(Course::where('status', 1)->with(['skillAreas', 'category'])->orderBy('title'), $request, ['title', 'short_description']);

        return view('themes.summit.learning.course-tags', [
            'courses' => $courses, 'areas' => SkillArea::where('active', true)->orderBy('position')->get(),
            'untagged' => Course::where('status', 1)->doesntHave('skillAreas')->count(),
        ]);
    }

    public function saveCourseTags(Request $request, int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);
        $data = $request->validate(['skill_areas' => ['nullable', 'array'], 'skill_areas.*' => ['integer', Rule::exists('skill_areas', 'id')]]);
        $course->skillAreas()->sync($data['skill_areas'] ?? []);

        return back()->with('success', __('ui.org.saved'));
    }

    /** Accept the keyword suggestions for every course that has no tags yet. */
    public function suggestCourseTags(CourseTagSuggester $suggester): RedirectResponse
    {
        $done = $suggester->applyToUntagged();

        return back()->with('success', trans_choice('ui.career.suggested_n', count($done), ['count' => count($done)]));
    }

    /* --------------------------------------------------------------- report */

    public function report()
    {
        $min = (int) config('home.min_group', 5);
        $goals = CareerGoal::where('status', 'active')->get();
        $areas = SkillArea::orderBy('position')->get()->keyBy('id');

        // counts only, and never for a group smaller than the privacy minimum
        $group = fn (string $field) => $goals->groupBy($field)->map->count()->sortDesc();
        $byArea = $goals->flatMap(fn ($g) => (array) $g->skill_area_ids)->countBy()->sortDesc();

        $covered = DB::table('learning_path_tags')->whereIn('learning_path_id', LearningPath::where('status', 'published')->pluck('id'))->pluck('skill_area_id')->unique();
        $demand = DB::table('career_demand')->get();
        $gapAreas = $demand->flatMap(fn ($d) => (array) json_decode((string) $d->skill_area_ids, true))->countBy()->sortDesc();
        $joined = $goals->filter(fn ($g): bool => (bool) $g->chosen_path_id)->count();
        $pathItems = LearningItem::where('type', LearningItem::TYPE_PATH)->whereIn('source_id', $goals->pluck('chosen_path_id')->filter())->get()->keyBy('source_id');
        $completed = $goals->filter(fn ($g) => $g->chosen_path_id && LearningRecord::where('user_id', $g->user_id)->where('learning_item_id', $pathItems->get($g->chosen_path_id)?->id)->where('status', LearningRecord::COMPLETED)->exists())->count();

        return view('themes.summit.learning.career-report', [
            'min' => $min, 'total' => $goals->count(), 'areas' => $areas, 'byDirection' => $group('direction'), 'byFamily' => $group('role_family'), 'byArea' => $byArea,
            'joined' => $joined, 'completed' => $completed,
            'gaps' => $gapAreas->map(fn ($n, $id) => ['n' => $n, 'covered' => $covered->contains((int) $id)]),
            'demandTotal' => $demand->count(),
        ]);
    }
}
