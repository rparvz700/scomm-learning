<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Student <-> course enrollment. status: success | pending (waiting approval)
        if (! Schema::hasTable('enrolls')) {
            Schema::create('enrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('status', 30)->default('pending');
                $table->timestamp('enrolled_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'course_id', 'status']);
            });
        }

        // One row per completed content item (content_id) or completed course (completed_course_id).
        if (! Schema::hasTable('completes')) {
            Schema::create('completes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('completed_course_id')->nullable()->index();
                $table->unsignedBigInteger('course_id')->nullable();
                $table->unsignedBigInteger('content_id')->nullable();
                $table->timestamp('completed_at')->useCurrent();

                $table->index(['user_id', 'course_id']);
                $table->index(['user_id', 'content_id']);
            });
        }

        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('review_id')->default(0)->nullable();
                $table->text('review')->nullable();
                $table->unsignedTinyInteger('rating')->nullable();
                $table->tinyInteger('status')->default(1)->nullable();
                $table->timestamps();

                $table->index(['course_id', 'status']);
            });
        }

        if (! Schema::hasTable('wishlists')) {
            Schema::create('wishlists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unique(['user_id', 'course_id']);
            });
        }

        // Q&A threads. discussion_id = 0 for a question, = parent id for a reply.
        if (! Schema::hasTable('discussions')) {
            Schema::create('discussions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->default(0)->nullable()->index();
                $table->unsignedBigInteger('content_id')->default(0)->nullable();
                $table->unsignedBigInteger('instructor_id')->default(0)->nullable();
                $table->unsignedBigInteger('user_id')->default(0)->nullable();
                $table->unsignedBigInteger('discussion_id')->default(0)->nullable()->index();
                $table->string('title')->nullable();
                $table->text('message')->nullable();
                $table->boolean('replied')->default(false)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assignment_submissions')) {
            Schema::create('assignment_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('course_id')->nullable()->index();
                $table->unsignedBigInteger('assignment_id')->nullable()->index();
                $table->unsignedBigInteger('instructor_id')->nullable();
                $table->longText('text_submission')->nullable();
                $table->decimal('earned_numbers', 8, 2)->nullable();
                $table->text('instructors_note')->nullable();
                $table->string('status')->nullable(); // submitting | submitted
                $table->boolean('is_evaluated')->default(false)->nullable();
                $table->timestamp('evaluated_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('discussions');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('completes');
        Schema::dropIfExists('enrolls');
    }
};
