<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarterPathsTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function titles(): array
    {
        return ['Summit Communications Ltd. Code of Conduct (CoC)', 'Summit Towers Ltd. Code of Conduct (CoC)', 'Words That Change Minds', 'The Power of Writing It Down', 'Good to Great by Jim Collins', 'Outliers: The Story of Success', 'Problem Solving 101', 'Rich Dad Poor Dad', 'Mindset: The New Psychology of Success',
            'The Mountain Is You', 'Mind Management, Not Time Management', 'Awaken the Giant Within', 'Kaizen', 'Getting Things Done by David Allen', '7 C\'s of Leadership', 'Artificial Intelligence Capabilities for Professionals', 'The Power of Habit', 'Situational Leadership Essentials',
            'RE-HUMANIZE', 'Co-Intelligence', 'Professional Business English', 'Why Zebras Don\'t Get Ulcers', 'Monthly Knowledge Byte', 'DRIVE by Daniel H. Pink', 'RIO Induction Program', 'The Making of a Manager', 'HOW TO TALK TO ANYONE'];
    }

    private function courses(): void
    {
        foreach ($this->titles() as $title) {
            Course::factory()->create(['status' => 1, 'company' => 'all', 'title' => $title]);
        }
    }

    public function test_ten_tagged_draft_paths_are_made_from_existing_courses(): void
    {
        $this->courses();

        $this->artisan('learning:starter-paths')->assertSuccessful();

        $this->assertSame(10, LearningPath::count());
        $this->assertSame(0, LearningPath::where('status', 'published')->count());   // drafts: L&D review first
        $lead = LearningPath::where('title', 'Leading Your First Team')->firstOrFail();
        $this->assertSame('builder', $lead->level);
        $this->assertSame(['lead'], $lead->prepares_for);
        $this->assertEqualsCanonicalizing(['leadership', 'communication'], $lead->skillAreas->pluck('slug')->all());
        $this->assertGreaterThanOrEqual(3, $lead->steps()->count());
        foreach (LearningPath::all() as $path) {
            $this->assertGreaterThanOrEqual(2, $path->steps()->count(), $path->title);
            $this->assertNotEmpty($path->skillAreas->all(), $path->title);
        }
    }

    public function test_running_it_again_changes_nothing_and_publish_is_opt_in(): void
    {
        $this->courses();
        $this->artisan('learning:starter-paths')->assertSuccessful();
        $ids = LearningPath::orderBy('id')->pluck('id')->all();

        $this->artisan('learning:starter-paths', ['--publish' => true])->expectsOutputToContain('already exists')->assertSuccessful();

        $this->assertSame($ids, LearningPath::orderBy('id')->pluck('id')->all());
        $this->assertSame(0, LearningPath::where('status', 'published')->count());   // existing paths are left alone
    }

    public function test_publish_and_dry_run_and_missing_courses(): void
    {
        $this->courses();
        $this->artisan('learning:starter-paths', ['--dry-run' => true])->expectsOutputToContain('Dry run')->assertSuccessful();
        $this->assertSame(0, LearningPath::count());

        $this->artisan('learning:starter-paths', ['--publish' => true])->assertSuccessful();
        $this->assertSame(10, LearningPath::where('status', 'published')->count());
    }

    public function test_paths_without_enough_matching_courses_are_skipped(): void
    {
        Course::factory()->create(['status' => 1, 'title' => 'Plant care']);

        $this->artisan('learning:starter-paths')->expectsOutputToContain('skipped')->assertSuccessful();

        $this->assertSame(0, LearningPath::count());
    }
}
