<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Stable identifiers for course content (so exports/imports can be matched), plus the tables behind import jobs and course versions.
 */
return new class extends Migration
{
    private const TABLES = ['courses', 'sections', 'contents', 'question_banks', 'questions', 'question_options'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (! Schema::hasColumn($name, 'uid')) {
                Schema::table($name, fn (Blueprint $table) => $table->uuid('uid')->nullable()->unique());
            }

            DB::table($name)->whereNull('uid')->orderBy('id')->select('id')->chunkById(1000, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    DB::table($name)->where('id', $row->id)->update(['uid' => (string) Str::uuid()]);
                }
            });
        }

        if (! Schema::hasTable('import_jobs')) {
            Schema::create('import_jobs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('filename');
                $table->string('status', 20)->default('previewed');   // previewed | imported | failed
                $table->unsignedBigInteger('course_id')->nullable();
                $table->json('report')->nullable();                   // counts, warnings, errors with JSON paths
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('course_versions')) {
            Schema::create('course_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('note')->nullable();
                $table->longText('snapshot');                          // the exported document (summit-course JSON)
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_versions');
        Schema::dropIfExists('import_jobs');

        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'uid')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->dropUnique(['uid']);
                    $table->dropColumn('uid');
                });
            }
        }
    }
};
