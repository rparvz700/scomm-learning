<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Learning Core: one registry of everything learnable (courses today; sessions, surveys, paths later), who it is assigned to,
 * and one record per person and item. Every module writes to learning_records, every screen reads from it.
 * No foreign keys, like the rest of the legacy schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_items')) {
            Schema::create('learning_items', function (Blueprint $table) {
                $table->id();
                $table->uuid('uid')->unique();
                $table->string('type', 30);                  // course | session | survey | path
                $table->string('module', 30)->default('courses');
                $table->unsignedBigInteger('source_id');     // id inside the owning module (courses.id ...)
                $table->string('title');
                $table->string('company', 50)->default('all')->index();
                $table->boolean('mandatory')->default(false);
                $table->string('status', 20)->default('draft')->index();   // draft | published | archived
                $table->timestamps();
                $table->unique(['type', 'source_id']);
            });
        }

        if (! Schema::hasTable('learning_assignments')) {
            Schema::create('learning_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('learning_item_id')->index();
                $table->string('target_type', 20);           // user | company | department | designation
                $table->string('target_id', 50);             // user id / company slug / department id / designation id
                $table->timestamp('due_at')->nullable();
                $table->json('reminder_days')->nullable();   // e.g. [7, 3, 1] days before due_at
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();
                $table->index(['target_type', 'target_id']);
            });
        }

        if (! Schema::hasTable('learning_records')) {
            Schema::create('learning_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('learning_item_id');
                $table->unsignedBigInteger('assignment_id')->nullable()->index();
                $table->string('status', 20)->default('not_started');   // not_started | in_progress | completed | expired
                $table->unsignedTinyInteger('progress')->default(0);
                $table->decimal('score', 5, 2)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('certificate_id', 64)->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'learning_item_id']);
                $table->index(['learning_item_id', 'status']);
                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_records');
        Schema::dropIfExists('learning_assignments');
        Schema::dropIfExists('learning_items');
    }
};
