<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Two level tree: category (step 0) -> topic (step 1). category_id = 0 means "root".
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('category_name')->nullable();
                $table->string('slug')->nullable()->index();
                $table->unsignedBigInteger('category_id')->default(0)->nullable()->index();
                $table->unsignedBigInteger('thumbnail_id')->nullable();
                $table->string('icon_class')->nullable();
                $table->tinyInteger('step')->default(0);
                $table->tinyInteger('status')->default(1)->nullable();
            });
        }

        if (! Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedBigInteger('parent_category_id')->nullable()->index();
                $table->unsignedBigInteger('second_category_id')->nullable()->index();
                $table->unsignedBigInteger('category_id')->nullable()->index();

                $table->string('title')->nullable();
                $table->string('slug')->nullable()->unique();
                $table->string('short_description')->nullable();
                $table->longText('description')->nullable();
                $table->text('benefits')->nullable();
                $table->text('requirements')->nullable();

                $table->tinyInteger('level')->default(0)->nullable();
                // 0 draft, 1 published, 2 pending approval, 3 blocked, 4 unpublished
                $table->tinyInteger('status')->default(0)->nullable()->index();
                $table->unsignedBigInteger('thumbnail_id')->nullable();
                $table->text('video_src')->nullable();
                $table->unsignedInteger('total_video_time')->nullable();

                // Enrollment behaviour (self enrollment, no purchase)
                $table->boolean('require_enroll')->default(true)->nullable();
                $table->boolean('require_login')->default(true)->nullable();
                $table->boolean('require_approval')->default(false)->nullable();

                // Denormalised counters (kept in sync by Course::syncCounters / Review)
                $table->unsignedInteger('total_lectures')->default(0)->nullable();
                $table->unsignedInteger('total_assignments')->default(0)->nullable();
                $table->unsignedInteger('total_quiz')->default(0)->nullable();
                $table->decimal('rating_value', 3, 2)->default(0)->nullable();
                $table->unsignedInteger('rating_count')->default(0)->nullable();
                $table->unsignedInteger('five_star_count')->default(0)->nullable();
                $table->unsignedInteger('four_star_count')->default(0)->nullable();
                $table->unsignedInteger('three_star_count')->default(0)->nullable();
                $table->unsignedInteger('two_star_count')->default(0)->nullable();
                $table->unsignedInteger('one_star_count')->default(0)->nullable();

                $table->boolean('is_featured')->nullable();
                $table->timestamp('featured_at')->nullable();
                $table->boolean('is_popular')->nullable();
                $table->timestamp('popular_added_at')->nullable();

                // Corporate fields
                $table->string('company', 50)->default('all')->nullable()->index(); // all | scomm | stl
                $table->string('hours_to_complete', 50)->default('1')->nullable();
                $table->timestamp('est_completion_date')->nullable();

                $table->timestamp('last_updated_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        // Course <-> instructor pivot
        if (! Schema::hasTable('course_user')) {
            Schema::create('course_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('permissions')->nullable();
                $table->timestamp('added_at')->nullable();
                $table->unique(['course_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('sections')) {
            Schema::create('sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('section_name')->nullable();
                $table->timestamp('unlock_date')->nullable();
                $table->unsignedSmallInteger('unlock_days')->nullable();
                $table->unsignedInteger('sort_order')->default(0)->nullable();
            });
        }

        // Lectures, assignments and quizzes all live in "contents" (item_type).
        if (! Schema::hasTable('contents')) {
            Schema::create('contents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->string('slug')->nullable()->index();
                $table->longText('text')->nullable();
                $table->text('video_src')->nullable();
                $table->unsignedInteger('video_time')->nullable();
                $table->string('item_type', 30)->nullable(); // lecture | assignment | quiz
                $table->boolean('is_preview')->default(false)->nullable();
                $table->tinyInteger('status')->default(0)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->nullable();
                $table->text('options')->nullable();
                $table->boolean('quiz_gradable')->nullable();
                $table->boolean('random_question')->default(true)->nullable();
                $table->timestamp('unlock_date')->nullable();
                $table->unsignedSmallInteger('unlock_days')->nullable();
                $table->timestamps();

                $table->index(['course_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('attachments')) {
            Schema::create('attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->nullable();
                $table->unsignedBigInteger('belongs_course_id')->nullable()->index();
                $table->unsignedBigInteger('content_id')->nullable()->index();
                $table->unsignedBigInteger('assignment_submission_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('media_id')->nullable();
                $table->string('hash_id')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('contents');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('course_user');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('categories');
    }
};
