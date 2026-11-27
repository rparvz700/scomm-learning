<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Learning\PathController;
use App\Models\CareerGoal;
use App\Models\LearningPath;
use App\Models\SkillArea;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\CareerMatcher;
use App\Services\PathProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The career goal finder: a few questions, suggested learning paths, and the person's saved goal (private unless they share it with their manager). */
class CareerController extends Controller
{
    /** The questions in order: field, whether an answer is needed, and the list of answers. */
    private const STEPS = [1 => 'role_family', 2 => 'experience', 3 => 'direction', 4 => 'skill_area_ids', 5 => 'weekly_hours', 6 => 'goal_type'];

    private const REQUIRED = ['direction', 'skill_area_ids'];

    public function index()
    {
        $user = Auth::user();

        return view('themes.summit.career.intro', ['goal' => CareerGoal::activeFor($user), 'draft' => CareerGoal::where('user_id', $user->id)->where('status', 'draft')->first()]);
    }

    public function step(int $n)
    {
        abort_unless(isset(self::STEPS[$n]), 404);
        $goal = CareerGoal::draftFor(Auth::user());
        $field = self::STEPS[$n];

        return view('themes.summit.career.step', [
            'n' => $n, 'total' => count(self::STEPS), 'field' => $field, 'goal' => $goal, 'required' => in_array($field, self::REQUIRED, true),
            'options' => $this->options($field), 'areas' => $field === 'skill_area_ids' ? SkillArea::where('active', true)->orderBy('position')->get() : collect(),
            'max' => (int) config('career.max_skill_areas', 3),
        ]);
    }

    public function saveStep(Request $request, int $n): RedirectResponse
    {
        abort_unless(isset(self::STEPS[$n]), 404);
        $field = self::STEPS[$n];
        $goal = CareerGoal::draftFor(Auth::user());

        if ($request->input('action') === 'back') {
            return redirect()->route('career.step', max(1, $n - 1));
        }
        if ($request->input('action') === 'skip' && ! in_array($field, self::REQUIRED, true)) {
            $goal->update([$field => null]);
        } else {
            $rule = $field === 'skill_area_ids'
                ? ['skill_area_ids' => ['required', 'array', 'min:1', 'max:'.(int) config('career.max_skill_areas', 3)], 'skill_area_ids.*' => ['integer', Rule::exists('skill_areas', 'id')->where('active', true)]]
                : [$field => [in_array($field, self::REQUIRED, true) ? 'required' : 'nullable', Rule::in(array_keys($this->options($field)))]];
            $data = $request->validate($rule, [$field.'.required' => __('ui.career.err_required'), $field.'.min' => __('ui.career.err_required'), $field.'.max' => __('ui.career.err_max', ['count' => (int) config('career.max_skill_areas', 3)])]);
            $goal->update([$field => $field === 'skill_area_ids' ? array_map('intval', $data[$field]) : ($data[$field] ?? null)]);
        }

        return $n >= count(self::STEPS) ? redirect()->route('career.result') : redirect()->route('career.step', $n + 1);
    }

    public function result(CareerMatcher $matcher)
    {
        $user = Auth::user();
        $goal = CareerGoal::where('user_id', $user->id)->where('status', 'draft')->first() ?? CareerGoal::activeFor($user);
        if (! $goal || ! $goal->direction || ! $goal->skill_area_ids) {
            return redirect()->route('career.step', $goal && $goal->direction ? 4 : 3)->with('error', __('ui.career.err_answer_first'));
        }

        $suggestions = $matcher->suggest($goal, $user);
        if ($suggestions['paths'] === []) {
            // nothing fits: tell L&D (once a day per person), so they can see which paths are missing
            DB::table('career_demand')->where('user_id', $user->id)->where('created_at', '<', now()->subDay())->delete();
            if (! DB::table('career_demand')->where('user_id', $user->id)->exists()) {
                DB::table('career_demand')->insert(['user_id' => $user->id, 'direction' => $goal->direction, 'role_family' => $goal->role_family, 'skill_area_ids' => json_encode($goal->skill_area_ids), 'created_at' => now()]);
            }
        }

        return view('themes.summit.career.result', ['goal' => $goal, 'paths' => $suggestions['paths'], 'courses' => $suggestions['courses'], 'areas' => SkillArea::whereIn('id', (array) $goal->skill_area_ids)->get()]);
    }

    /** Save the goal and join the chosen path. */
    public function choose(int $pathId, AssignmentService $service, PathProgress $progress)
    {
        $user = Auth::user();
        $path = LearningPath::where('status', 'published')->whereIn('company', array_filter([$user->company_name, 'all']))->findOrFail($pathId);
        $this->activate($user, $path->id);

        return app(PathController::class)->start($path->id, $service, $progress);
    }

    /** Save the goal without choosing a path. */
    public function save(): RedirectResponse
    {
        $this->activate(Auth::user(), null);

        return redirect()->route('career.goal')->with('success', __('ui.career.goal_saved'));
    }

    public function goal()
    {
        $user = Auth::user();
        $goal = CareerGoal::activeFor($user);
        abort_unless($goal !== null, 404);

        return view('themes.summit.career.goal', ['goal' => $goal, 'areas' => SkillArea::whereIn('id', (array) $goal->skill_area_ids)->get(), 'manager' => $user->manager]);
    }

    public function share(Request $request): RedirectResponse
    {
        $goal = CareerGoal::activeFor(Auth::user());
        abort_unless($goal !== null, 404);
        $goal->update(['share_with_manager' => $request->boolean('share')]);

        return back()->with('success', __('ui.career.share_saved'));
    }

    /** Remove the goal and everything linked to it. */
    public function clear(): RedirectResponse
    {
        $id = Auth::id();
        CareerGoal::where('user_id', $id)->delete();
        DB::table('career_demand')->where('user_id', $id)->delete();

        return redirect()->route('career.index')->with('success', __('ui.career.cleared'));
    }

    /** The finished draft becomes the person's goal; an earlier goal is archived. */
    private function activate(User $user, ?int $pathId): void
    {
        $draft = CareerGoal::where('user_id', $user->id)->where('status', 'draft')->first() ?? CareerGoal::activeFor($user);
        abort_unless($draft && $draft->direction && $draft->skill_area_ids, 422);

        DB::transaction(function () use ($user, $draft, $pathId) {
            $share = (bool) CareerGoal::activeFor($user)?->share_with_manager;
            CareerGoal::where('user_id', $user->id)->where('status', 'active')->where('id', '!=', $draft->id)->update(['status' => 'dropped']);
            $draft->update(['status' => 'active', 'chosen_path_id' => $pathId ?? $draft->chosen_path_id, 'share_with_manager' => $draft->share_with_manager || $share]);
        });
    }

    /** @return array<string, string> answer => label */
    private function options(string $field): array
    {
        $keys = match ($field) {
            'role_family' => (array) config('career.families'), 'experience' => array_keys((array) config('career.experience')), 'direction' => (array) config('career.directions'),
            'weekly_hours' => array_keys((array) config('career.weekly_hours')), 'goal_type' => (array) config('career.goal_types'), default => [],
        };
        $prefix = ['role_family' => 'family', 'experience' => 'exp', 'direction' => 'dir', 'weekly_hours' => 'hours', 'goal_type' => 'type'][$field] ?? $field;

        return collect($keys)->mapWithKeys(fn ($k) => [(string) $k => __('ui.career.'.$prefix.'_'.$k)])->all();
    }
}
