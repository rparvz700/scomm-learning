<?php

namespace App\Services;

use App\Models\CareerGoal;
use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\LearningRecord;
use App\Models\SkillArea;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Suggests learning paths for a career goal from the questionnaire answers and the career tags L&D put on paths. No AI: every point of a score
 * comes from a rule below, so the reasons shown to the person are always true. Only published paths the person may see are ever suggested.
 */
class CareerMatcher
{
    /**
     * @return array{paths: list<array{path: LearningPath, score: int, label: string, reasons: list<array{key: string, params: array<string, string>}>, gains: list<string>, hours: int|null, weeks: int|null, record: LearningRecord|null, courses: int}>, courses: Collection<int, Course>}
     */
    public function suggest(CareerGoal $goal, User $user): array
    {
        $chosen = array_map('intval', (array) $goal->skill_area_ids);
        $areas = SkillArea::whereIn('id', $chosen)->get()->keyBy('id');
        $candidates = $this->candidates($user);
        $records = LearningRecord::where('user_id', $user->id)->whereIn('learning_item_id', $candidates->map(fn (LearningPath $p) => $p->item()?->id)->filter())->get()->keyBy('learning_item_id');
        $counts = LearningPathCourse::whereIn('learning_path_id', $candidates->pluck('id'))->selectRaw('learning_path_id, count(*) as n')->groupBy('learning_path_id')->pluck('n', 'learning_path_id');

        $scored = [];
        foreach ($candidates as $path) {
            $record = $records->get($path->item()?->id);
            if ($record?->status === LearningRecord::COMPLETED) {
                continue;   // already done: nothing to suggest
            }
            [$score, $reasons] = $this->score($path, $goal, $chosen, $areas);
            if ($score >= (int) config('career.min_score', 40)) {
                $hours = $path->estimated_hours;
                $perWeek = (int) (config('career.weekly_hours')[$goal->weekly_hours] ?? 0);
                $scored[] = [
                    'path' => $path, 'score' => $score, 'label' => $this->label($score), 'reasons' => $reasons,
                    'gains' => $path->skillAreas->map(fn (SkillArea $a) => $a->name())->all(), 'hours' => $hours,
                    'weeks' => $hours && $perWeek ? (int) ceil($hours / $perWeek) : null, 'record' => $record, 'courses' => (int) ($counts[$path->id] ?? 0),
                ];
            }
        }
        usort($scored, fn ($a, $b) => [$b['score'], $b['path']->id] <=> [$a['score'], $a['path']->id]);
        $paths = array_slice($scored, 0, (int) config('career.max_paths', 3));

        // no path fits well, or the person asked for short topics: courses that cover their interest areas
        $courses = ($paths === [] || $goal->goal_type === 'topics') ? $this->courses($chosen, $user) : collect();

        return ['paths' => $paths, 'courses' => $courses];
    }

    /** Published paths for the person's company, leaving out compliance paths (mandatory ones are not career moves). @return Collection<int, LearningPath> */
    private function candidates(User $user): Collection
    {
        $paths = LearningPath::with('skillAreas')->where('status', 'published')->whereIn('company', array_filter([$user->company_name, 'all']))->get();
        $mandatory = LearningItem::where('type', LearningItem::TYPE_PATH)->where('mandatory', true)->whereIn('source_id', $paths->pluck('id'))->pluck('source_id')->flip();

        return $paths->reject(fn (LearningPath $p) => $mandatory->has($p->id))->values();
    }

    /**
     * @param  list<int>  $chosen
     * @param  Collection<int, SkillArea>  $areas
     * @return array{0: int, 1: list<array{key: string, params: array<string, string>}>}
     */
    private function score(LearningPath $path, CareerGoal $goal, array $chosen, Collection $areas): array
    {
        $w = (array) config('career.weights');
        $score = 0.0;
        $reasons = [];

        // topics: how many of the chosen areas the path covers
        $covered = array_values(array_intersect($chosen, $path->skillAreas->pluck('id')->all()));
        if ($chosen !== [] && $covered === []) {
            return [0, []];   // nothing in common with the chosen topics: never a suggestion, whatever else fits
        }
        if ($covered !== []) {
            $score += $w['skills'] * count($covered) / count($chosen);
            $reasons[] = ['key' => 'covers', 'params' => ['areas' => collect($covered)->map(fn ($id) => $areas->get($id)?->name())->filter()->implode(', ')]];
        }

        // direction: does the path prepare for where the person wants to go
        $prepares = (array) $path->prepares_for;
        if ($goal->direction && in_array($goal->direction, $prepares, true)) {
            $score += $w['direction'];
            $reasons[] = ['key' => 'prepares', 'params' => ['direction' => __('ui.career.dir_'.$goal->direction)]];
        } elseif ($goal->direction === 'unsure' && $prepares !== []) {
            $score += $w['direction'] / 2;   // no preference: any path that prepares for something earns half
        }

        // level: starter for under a year, builder for one to seven years, advanced beyond
        $years = (float) (config('career.experience')[$goal->experience] ?? 0);
        if ($path->level && $goal->experience) {
            $wanted = $years < 1 ? 'starter' : ($years > 7 ? 'advanced' : 'builder');
            $levels = (array) config('career.levels');
            $gap = abs(array_search($path->level, $levels, true) - array_search($wanted, $levels, true));
            $score += $gap === 0 ? $w['level'] : ($gap === 1 ? $w['level'] / 2 : 0);
            $gap === 0 && $reasons[] = ['key' => 'level', 'params' => ['level' => __('ui.career.level_'.$path->level)]];
        }

        // role family
        $families = (array) $path->role_families;
        if ($goal->role_family && in_array($goal->role_family, $families, true)) {
            $score += $w['family'];
            $reasons[] = ['key' => 'family', 'params' => ['family' => __('ui.career.family_'.$goal->role_family)]];
        } elseif ($families === []) {
            $score += $w['family'] / 2;   // meant for everybody
        }

        // length against the weekly time
        $perWeek = (int) (config('career.weekly_hours')[$goal->weekly_hours] ?? 0);
        if ($path->estimated_hours && $perWeek) {
            $weeks = $path->estimated_hours / $perWeek;
            $comfortable = (int) config('career.weeks_comfortable', 12);
            $score += $weeks <= $comfortable ? $w['time'] : ($weeks <= $comfortable * 2 ? $w['time'] / 2 : 0);
            $weeks <= $comfortable && $reasons[] = ['key' => 'time', 'params' => ['weeks' => (string) (int) ceil($weeks)]];
        } else {
            $score += $w['time'] / 2;
        }

        return [(int) round($score), $reasons];
    }

    private function label(int $score): string
    {
        return $score >= (int) config('career.strong', 70) ? 'strong' : ($score >= (int) config('career.good', 55) ? 'good' : 'partial');
    }

    /**
     * Courses that cover the chosen interest areas, taking the tags of the paths they belong to (courses carry no tags of their own).
     *
     * @param  list<int>  $chosen
     * @return Collection<int, Course>
     */
    private function courses(array $chosen, User $user): Collection
    {
        if ($chosen === []) {
            return collect();
        }
        $pathIds = LearningPath::where('status', 'published')->whereIn('company', array_filter([$user->company_name, 'all']))
            ->whereIn('id', DB::table('learning_path_tags')->whereIn('skill_area_id', $chosen)->pluck('learning_path_id'))->pluck('id');
        $itemIds = LearningPathCourse::whereIn('learning_path_id', $pathIds)->pluck('learning_item_id');
        $tagged = DB::table('course_skill_areas')->whereIn('skill_area_id', $chosen)->pluck('course_id');   // the course's own tags
        $courseIds = LearningItem::where('type', LearningItem::TYPE_COURSE)->whereIn('id', $itemIds)->pluck('source_id')->merge($tagged)->unique();   // plus the tags of the paths it belongs to
        $taken = LearningRecord::where('user_id', $user->id)->where('status', LearningRecord::COMPLETED)->pluck('learning_item_id');
        $done = LearningItem::where('type', LearningItem::TYPE_COURSE)->whereIn('id', $taken)->pluck('source_id');

        return Course::publish()->with(['author', 'media'])->whereIn('company', array_filter([$user->company_name, 'all']))->whereIn('id', $courseIds)->whereNotIn('id', $done)->limit((int) config('career.max_courses', 5))->get();
    }
}
