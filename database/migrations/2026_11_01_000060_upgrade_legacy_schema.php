<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings a database that was restored from the old production dump
 * (learning_mng_system.sql, built by the original Teachify migrations plus hand edits)
 * up to the schema produced by the baseline migrations. On a fresh install every
 * check below finds nothing to do.
 *
 * Nothing destructive happens here: the unused legacy tables (payments, earnings,
 * withdraws, users2, nni_all) are left alone and can be dropped manually once the
 * team has archived them.
 */
return new class extends Migration
{
    /** [table, column, default] — tinyint counters/ordering columns that overflow at 127. */
    private array $widen = [
        ['courses', 'total_lectures', 0],
        ['courses', 'total_assignments', 0],
        ['courses', 'total_quiz', 0],
        ['courses', 'rating_count', 0],
        ['courses', 'five_star_count', 0],
        ['courses', 'four_star_count', 0],
        ['courses', 'three_star_count', 0],
        ['courses', 'two_star_count', 0],
        ['courses', 'one_star_count', 0],
        ['contents', 'sort_order', 0],
        ['sections', 'sort_order', 0],
        ['question_options', 'sort_order', 0],
    ];

    /** [table, columns, index name] */
    private array $indexes = [
        ['users', ['emp_id'], 'users_emp_id_index'],
        ['users', ['company_name'], 'users_company_name_index'],
        ['users', ['user_type'], 'users_user_type_index'],
        ['courses', ['slug'], 'courses_slug_index'],
        ['courses', ['status'], 'courses_status_index'],
        ['courses', ['company'], 'courses_company_index'],
        ['courses', ['category_id'], 'courses_category_id_index'],
        ['categories', ['slug'], 'categories_slug_index'],
        ['categories', ['category_id'], 'categories_category_id_index'],
        ['contents', ['course_id', 'sort_order'], 'contents_course_id_sort_order_index'],
        ['contents', ['slug'], 'contents_slug_index'],
        ['sections', ['course_id'], 'sections_course_id_index'],
        ['enrolls', ['user_id', 'course_id', 'status'], 'enrolls_user_id_course_id_status_index'],
        ['completes', ['user_id', 'course_id'], 'completes_user_id_course_id_index'],
        ['completes', ['user_id', 'content_id'], 'completes_user_id_content_id_index'],
        ['reviews', ['course_id', 'status'], 'reviews_course_id_status_index'],
        ['attachments', ['content_id'], 'attachments_content_id_index'],
        ['attachments', ['hash_id'], 'attachments_hash_id_index'],
        ['attempts', ['user_id', 'quiz_id'], 'attempts_user_id_quiz_id_index'],
        ['answers', ['attempt_id'], 'answers_attempt_id_index'],
        ['questions', ['quiz_id'], 'questions_quiz_id_index'],
        ['question_options', ['question_id'], 'question_options_question_id_index'],
        ['posts', ['slug'], 'posts_slug_index'],
        ['options', ['option_key'], 'options_option_key_index'],
        ['wishlists', ['user_id', 'course_id'], 'wishlists_user_id_course_id_index'],
    ];

    public function up(): void
    {
        $previousMode = $this->relaxMySqlMode();
        $this->clearZeroDates();

        // 1. The odd table name from the SComm customisation.
        if (Schema::hasTable('user_access_log_table') && ! Schema::hasTable('user_access_logs')) {
            Schema::rename('user_access_log_table', 'user_access_logs');
        }

        // 2. Columns the application uses but the production dump never had.
        if (Schema::hasTable('attachments') && ! Schema::hasColumn('attachments', 'assignment_submission_id')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->unsignedBigInteger('assignment_submission_id')->nullable()->index();
            });
        }
        if (Schema::hasTable('failed_jobs') && ! Schema::hasColumn('failed_jobs', 'uuid')) {
            Schema::table('failed_jobs', function (Blueprint $table) {
                $table->string('uuid')->nullable()->unique()->after('id');
            });
        }

        // 3. tinyint counters -> unsigned integers.
        foreach ($this->widen as [$tableName, $column, $default]) {
            if (! Schema::hasColumn($tableName, $column)) {
                continue;
            }
            $current = collect(Schema::getColumns($tableName))->firstWhere('name', $column);
            if (($current['type_name'] ?? '') !== 'tinyint') {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($column, $default) {
                $table->unsignedInteger($column)->nullable()->default($default)->change();
            });
        }

        // 4. Missing indexes (non unique, so existing duplicates can never block the upgrade).
        foreach ($this->indexes as [$tableName, $columns, $name]) {
            if (! Schema::hasTable($tableName) || Schema::hasIndex($tableName, $columns)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($columns, $name) {
                $table->index($columns, $name);
            });
        }

        $this->restoreMySqlMode($previousMode);
    }

    /**
     * The old dump contains "0000-00-00" dates, which MySQL's default strict mode refuses to
     * copy while altering a table. Relax the zero-date rules for this session only.
     */
    private function relaxMySqlMode(): ?string
    {
        if (DB::getDriverName() !== 'mysql') {
            return null;
        }

        $mode = DB::selectOne('select @@SESSION.sql_mode as mode')->mode;
        $relaxed = array_diff(explode(',', $mode), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES']);
        DB::statement('set session sql_mode = ?', [implode(',', $relaxed)]);

        return $mode;
    }

    private function restoreMySqlMode(?string $mode): void
    {
        if ($mode !== null) {
            DB::statement('set session sql_mode = ?', [$mode]);
        }
    }

    /** Turn zero dates into NULL in nullable date/time columns of the application tables. */
    private function clearZeroDates(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $columns = DB::select(
            "select table_name as tbl, column_name as col from information_schema.columns
             where table_schema = database() and data_type in ('timestamp', 'datetime', 'date') and is_nullable = 'YES'"
        );

        foreach ($columns as $column) {
            DB::table($column->tbl)->whereRaw("`{$column->col}` = '0000-00-00 00:00:00' or `{$column->col}` = '0000-00-00'")->update([$column->col => null]);
        }
    }

    public function down(): void
    {
        // Intentionally empty: widening columns and adding indexes is not worth reverting.
    }
};
