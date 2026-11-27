<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Services\CourseTagSuggester;
use Illuminate\Console\Command;

/** Suggest (and with --apply, save) skill-area tags for published courses that have none. */
class CareerTagCourses extends Command
{
    protected $signature = 'career:tag-courses {--apply : Save the suggested tags (without it nothing is written)}';

    protected $description = 'Suggest skill-area tags for untagged courses from their title, description and category';

    public function handle(CourseTagSuggester $suggester): int
    {
        $result = $suggester->applyToUntagged((bool) $this->option('apply'));
        $titles = Course::whereIn('id', array_keys($result))->pluck('title', 'id');
        $this->table(['Course', 'Suggested tags'], collect($result)->map(fn ($slugs, $id) => [mb_strimwidth((string) $titles[$id], 0, 60, '…'), implode(', ', $slugs)])->values()->all());
        $untouched = Course::where('status', 1)->doesntHave('skillAreas')->whereNotIn('id', array_keys($result))->count();
        $this->info(($this->option('apply') ? 'Tagged ' : 'Would tag ').count($result).' course(s). '.($this->option('apply') ? $untouched.' still untagged (no keyword matched).' : 'Run again with --apply to save.'));

        return self::SUCCESS;
    }
}
