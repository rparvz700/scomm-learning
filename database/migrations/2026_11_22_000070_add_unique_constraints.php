<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One enrolment / wishlist entry / instructor assignment per user and course. The production data contains
 * duplicates (double clicks, bulk imports); the best row of every group is kept, the others are removed first.
 */
return new class extends Migration
{
    /** table => [columns, "keep" ordering: SQL expression, lower is better] */
    private array $targets = [
        'enrolls' => [['user_id', 'course_id'], "case status when 'success' then 0 when 'pending' then 1 else 2 end, id"],
        'wishlists' => [['user_id', 'course_id'], 'id'],
        'course_user' => [['user_id', 'course_id'], 'id'],
    ];

    public function up(): void
    {
        foreach ($this->targets as $table => [$columns, $order]) {
            if (! Schema::hasTable($table) || $this->hasUnique($table, $columns)) {
                continue;
            }

            $this->removeDuplicates($table, $columns, $order);

            Schema::table($table, function (Blueprint $blueprint) use ($columns, $table) {
                $blueprint->unique($columns, $table.'_'.implode('_', $columns).'_unique');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->targets as $table => [$columns]) {
            if (Schema::hasTable($table) && $this->hasUnique($table, $columns)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($table.'_'.implode('_', $columns).'_unique'));
            }
        }
    }

    private function hasUnique(string $table, array $columns): bool
    {
        return Schema::hasIndex($table, $columns, 'unique');
    }

    private function removeDuplicates(string $table, array $columns, string $order): void
    {
        $groups = DB::table($table)->select($columns)->groupBy($columns)->havingRaw('count(*) > 1')->get();

        foreach ($groups as $group) {
            $rows = DB::table($table)->where((array) $group)->orderByRaw($order)->pluck('id');

            // keep the first (best) row, delete the rest
            DB::table($table)->whereIn('id', $rows->slice(1)->all())->delete();
        }
    }
};
