<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The production database has no foreign keys, so rows pointing at deleted users, courses or
 * lectures accumulated. This finds (and with --delete removes) them.
 */
class CleanOrphans extends Command
{
    protected $signature = 'lms:clean-orphans {--delete : Actually delete the rows (default is a report only)}';

    protected $description = 'Report or remove rows that point at users, courses or lectures that no longer exist';

    /** [table, column, parent table] */
    private const RELATIONS = [
        ['enrolls', 'user_id', 'users'], ['enrolls', 'course_id', 'courses'],
        ['completes', 'user_id', 'users'], ['completes', 'course_id', 'courses'], ['completes', 'content_id', 'contents'],
        ['reviews', 'user_id', 'users'], ['reviews', 'course_id', 'courses'],
        ['wishlists', 'user_id', 'users'], ['wishlists', 'course_id', 'courses'],
        ['course_user', 'user_id', 'users'], ['course_user', 'course_id', 'courses'],
        ['attempts', 'user_id', 'users'], ['attempts', 'quiz_id', 'contents'],
        ['answers', 'attempt_id', 'attempts'], ['answers', 'question_id', 'questions'],
        ['assignment_submissions', 'user_id', 'users'], ['assignment_submissions', 'assignment_id', 'contents'],
        ['attachments', 'content_id', 'contents'], ['attachments', 'assignment_submission_id', 'assignment_submissions'],
        ['discussions', 'course_id', 'courses'], ['discussions', 'content_id', 'contents'],
        ['sections', 'course_id', 'courses'],
        ['contents', 'course_id', 'courses'], ['contents', 'section_id', 'sections'],
        ['questions', 'quiz_id', 'contents'], ['question_options', 'question_id', 'questions'],
        ['question_banks', 'quiz_id', 'contents'],
    ];

    public function handle(): int
    {
        $total = 0;

        // Order matters when deleting: parents first, so their children show up in the same run's later checks.
        foreach (self::RELATIONS as [$table, $column, $parent]) {
            $query = fn (): Builder => DB::table($table)
                ->whereNotNull($column)
                ->where($column, '>', 0)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from($parent)->whereColumn("{$parent}.id", "{$table}.{$column}"));

            $count = $query()->count();
            if ($count === 0) {
                continue;
            }

            $total += $count;
            $this->line(sprintf('%-24s %-26s -> %-10s %d orphan row(s)', $table, $column, $parent, $count));

            if ($this->option('delete')) {
                $query()->delete();
            }
        }

        $this->info($total === 0 ? 'No orphans found.' : $total.' orphan row(s) '.($this->option('delete') ? 'deleted.' : 'found. Re-run with --delete to remove them.'));

        return self::SUCCESS;
    }
}
