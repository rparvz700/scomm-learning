<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\LearningItem;
use App\Models\LearningPath;
use App\Models\LearningPathCourse;
use App\Models\SkillArea;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates ten starter learning paths, one per dimension, from courses that already exist (matched by title words), with career tags so the
 * career goal finder can suggest them. Safe to run again: a path whose title exists is left alone. Paths start as drafts unless --publish is given.
 */
class SeedStarterPaths extends Command
{
    protected $signature = 'learning:starter-paths {--publish : Publish the paths at once (otherwise they are drafts for L&D to review)} {--dry-run : Show what would be created and change nothing}';

    protected $description = 'Create ten starter learning paths in different dimensions from the existing courses';

    /** title => [description, skill area slugs, level, prepares for, role families, hours, words that find the courses by title] */
    private const PATHS = [
        'Leading Your First Team' => ['Practical leadership for new and aspiring team leaders: how to lead, motivate and grow people.', ['leadership', 'communication'], 'builder', ['lead'], ['management', 'operations', 'service'], 16, ['7 C', 'Situational Leadership', 'Making of a Manager', 'DRIVE', 'Good to Great']],
        'Communication That Works' => ['Speak, write and listen so that people understand and act.', ['communication'], 'starter', ['grow', 'specialist', 'move'], [], 12, ['Business English', 'TALK TO ANYONE', 'Words That Change Minds', 'Writing It Down']],
        'Productivity and Focus' => ['Manage your attention and energy: habits, systems and getting things done.', ['personal', 'projects'], 'starter', ['grow', 'unsure'], [], 10, ['Getting Things Done', 'Mind Management', 'Power of Habit', 'Kaizen']],
        'Growth Mindset and Resilience' => ['Build confidence, handle stress and keep going when work gets hard.', ['personal'], 'builder', ['grow', 'move', 'unsure'], [], 12, ['Mindset', 'Mountain Is You', 'Awaken the Giant', 'Zebras']],
        'Working with AI' => ['Understand what AI can do for your work and how to use it well.', ['digital', 'technical'], 'builder', ['specialist', 'move', 'grow'], ['it', 'engineering', 'management'], 8, ['Artificial Intelligence', 'Co-Intelligence', 'RE-HUMANIZE']],
        'Business Thinking' => ['How successful organisations and people think about money, strategy and success.', ['finance', 'leadership'], 'builder', ['grow', 'lead', 'move'], ['finance', 'management', 'sales'], 14, ['Good to Great', 'Rich Dad', 'Outliers', 'Problem Solving 101']],
        'Problem Solving and Decision Making' => ['Structure problems, decide well and follow through.', ['personal', 'projects'], 'builder', ['specialist', 'grow'], ['operations', 'engineering', 'it'], 10, ['Problem Solving 101', 'Outliers', 'Mind Management', 'Getting Things Done']],
        'Influence and Persuasion' => ['Win people over with words, motivation and genuine conversation.', ['sales', 'communication'], 'builder', ['move', 'specialist', 'lead'], ['sales', 'service', 'management'], 11, ['Words That Change Minds', 'TALK TO ANYONE', 'DRIVE', 'Outliers']],
        'Compliance and Ethics Essentials' => ['The code of conduct every colleague is expected to know.', ['compliance'], 'starter', ['grow'], [], 2, ['Code of Conduct']],
        'New Joiner Journey' => ['A first path for people who have just joined: induction, conduct and everyday knowledge.', ['compliance', 'personal'], 'starter', ['grow', 'unsure'], [], 6, ['Induction', 'Code of Conduct', 'Knowledge Byte', 'Business English']],
    ];

    public function handle(): int
    {
        $areas = SkillArea::pluck('id', 'slug');
        $publish = (bool) $this->option('publish');
        $rows = [];

        foreach (self::PATHS as $title => [$description, $tags, $level, $prepares, $families, $hours, $words]) {
            if (LearningPath::where('title', $title)->exists()) {
                $rows[] = [$title, '—', 'already exists, left alone'];

                continue;
            }
            $courses = $this->courses($words);
            if ($courses->count() < 2) {
                $rows[] = [$title, (string) $courses->count(), 'skipped: fewer than 2 matching courses'];

                continue;
            }
            if (! $this->option('dry-run')) {
                $path = LearningPath::create(['title' => $title, 'description' => $description, 'company' => 'all', 'status' => $publish ? 'published' : 'draft', 'level' => $level,
                    'prepares_for' => $prepares, 'role_families' => $families ?: null, 'estimated_hours' => $hours]);
                $path->skillAreas()->sync($areas->only($tags)->values()->all());
                foreach ($courses->values() as $position => $course) {
                    LearningPathCourse::create(['learning_path_id' => $path->id, 'learning_item_id' => LearningItem::forCourse($course)->id, 'position' => $position + 1]);
                }
            }
            $rows[] = [$title, (string) $courses->count(), ($this->option('dry-run') ? 'would create' : 'created').' ('.($publish ? 'published' : 'draft').')'];
        }

        $this->table(['Path', 'Courses', 'Result'], $rows);
        $this->info($this->option('dry-run') ? 'Dry run: nothing was changed.' : ($publish ? 'Done. The paths are published.' : 'Done. The paths are drafts: review them in Manage → Learning paths and publish the ones you want.'));

        return self::SUCCESS;
    }

    /** The published courses whose title contains any of the words, in the order of the words. @return \Illuminate\Support\Collection<int, Course> */
    private function courses(array $words)
    {
        $found = collect();
        foreach ($words as $word) {
            foreach (Course::where('status', 1)->where('title', 'like', '%'.Str::replace(['%', '_'], ['\%', '\_'], $word).'%')->orderBy('id')->get() as $course) {
                $found->put($course->id, $course);
            }
        }

        return $found->unique('title')->values();
    }
}
