<?php

namespace App\Services;

use App\Models\Course;
use App\Models\SkillArea;
use Illuminate\Support\Str;

/**
 * Proposes skill-area tags for a course from its title, short description and category, using the keyword lists in config/career.php.
 * It only proposes: L&D can accept the suggestions or tag by hand. A course with no keyword hit gets no tags rather than a wrong one.
 */
class CourseTagSuggester
{
    /** @return list<string> skill area slugs */
    public function suggest(Course $course): array
    {
        // the company's own name must not count as a topic ("Summit Communications" is not a communication course)
        $text = Str::lower(trim(str_ireplace(['Summit Communications', 'Summit Towers'], '', implode(' ', array_filter([$course->title, $course->short_description, data_get($course->category, 'category_name')])))));
        $hits = [];
        foreach ((array) config('career.keywords') as $slug => $words) {
            foreach ($words as $word) {
                if (preg_match('/(?<![a-z])'.preg_quote(Str::lower($word), '/').'/u', $text)) {
                    $hits[$slug] = ($hits[$slug] ?? 0) + 1;
                }
            }
        }
        arsort($hits);

        return array_slice(array_keys($hits), 0, 3);
    }

    /** Tag every published course that has no tags yet; returns what was done: course id => list of slugs. @return array<int, list<string>> */
    public function applyToUntagged(bool $write = true): array
    {
        $areas = SkillArea::pluck('id', 'slug');
        $done = [];
        foreach (Course::query()->where('status', 1)->with('category')->doesntHave('skillAreas')->get() as $course) {
            $slugs = array_values(array_filter($this->suggest($course), fn ($s) => $areas->has($s)));
            if ($slugs === []) {
                continue;
            }
            $write && $course->skillAreas()->syncWithoutDetaching($areas->only($slugs)->values()->all());
            $done[$course->id] = $slugs;
        }

        return $done;
    }
}
