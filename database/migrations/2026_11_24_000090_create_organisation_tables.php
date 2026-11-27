<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * People and organisation (Core). Maintained by admins in the portal for now; every table carries a nullable
 * external_ref so a later HR database sync can match records without re-creating them.
 * No foreign keys, like the rest of the legacy schema (orphans are handled by lms:clean-orphans).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 50)->unique();   // matches users.company_name / courses.company
                $table->string('name');
                $table->string('external_ref')->nullable()->index();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('name');
                $table->string('external_ref')->nullable()->index();
                $table->timestamps();
                $table->unique(['company_id', 'name']);
            });
        }

        if (! Schema::hasTable('designations')) {
            Schema::create('designations', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('external_ref')->nullable()->index();
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            foreach (['department_id', 'designation_id', 'manager_id'] as $column) {
                if (! Schema::hasColumn('users', $column)) {
                    $table->unsignedBigInteger($column)->nullable()->index();
                }
            }
            if (! Schema::hasColumn('users', 'joined_at')) {
                $table->date('joined_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'external_ref')) {
                $table->string('external_ref')->nullable()->index();
            }
        });

        $this->backfillCompanies();
    }

    /** One company row for every code already in use (configured ones first, then whatever users carry). */
    private function backfillCompanies(): void
    {
        $now = now();
        $known = collect(config('lms.companies', []))->map(fn ($c) => $c['label'] ?? null)->all();

        $slugs = DB::table('users')->whereNotNull('company_name')->where('company_name', '!=', '')->distinct()->pluck('company_name')
            ->merge(array_keys($known))->unique();

        foreach ($slugs as $slug) {
            $slug = mb_strtolower(trim((string) $slug));
            if ($slug === '' || DB::table('companies')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('companies')->insert([
                'slug' => $slug,
                'name' => $known[$slug] ?? strtoupper($slug),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['department_id', 'designation_id', 'manager_id', 'joined_at', 'external_ref'],
                fn ($c) => Schema::hasColumn('users', $c),
            )));
        });

        Schema::dropIfExists('designations');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('companies');
    }
};
