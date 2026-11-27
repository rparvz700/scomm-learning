<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Learning paths, publish scheduling / recertification fields and outline edit locks. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_paths')) {
            Schema::create('learning_paths', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('company', 50)->default('all');
                $table->string('status', 20)->default('draft');   // draft | published | archived
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('learning_path_courses')) {
            Schema::create('learning_path_courses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('learning_path_id')->index();
                $table->unsignedBigInteger('learning_item_id')->index();   // a course item
                $table->unsignedSmallInteger('position')->default(0);
                $table->unique(['learning_path_id', 'learning_item_id']);
            });
        }

        Schema::table('courses', function (Blueprint $table) {
            foreach (['publish_at', 'unpublish_at', 'review_due_at'] as $column) {
                if (! Schema::hasColumn('courses', $column)) {
                    $table->timestamp($column)->nullable();
                }
            }
        });

        Schema::table('learning_items', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_items', 'recertify_months')) {
                $table->unsignedSmallInteger('recertify_months')->nullable();
            }
        });

        if (! Schema::hasTable('outline_locks')) {
            Schema::create('outline_locks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->index();
                $table->unsignedBigInteger('content_id')->unique();
                $table->unsignedBigInteger('user_id');
                $table->timestamp('expires_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('outline_locks');
        Schema::table('learning_items', fn (Blueprint $t) => $t->dropColumn('recertify_months'));
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn(['publish_at', 'unpublish_at', 'review_due_at']));
        Schema::dropIfExists('learning_path_courses');
        Schema::dropIfExists('learning_paths');
    }
};
