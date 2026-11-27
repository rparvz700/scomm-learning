<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A quiz is a row in "contents" with item_type = quiz; question banks group its questions.
        if (! Schema::hasTable('question_banks')) {
            Schema::create('question_banks', function (Blueprint $table) {
                $table->id();
                $table->string('question_bank_title')->nullable();
                $table->unsignedBigInteger('quiz_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedTinyInteger('status')->default(1); // 0 disabled, 1 enabled
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('questions')) {
            Schema::create('questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('quiz_id')->nullable()->index();
                $table->unsignedBigInteger('question_bank_id')->nullable()->index();
                $table->string('title', 500)->nullable();
                $table->unsignedBigInteger('image_id')->nullable();
                $table->string('type', 20)->nullable(); // radio | checkbox | text ...
                $table->decimal('score', 5, 1)->nullable();
                $table->unsignedInteger('sort_order')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasTable('question_options')) {
            Schema::create('question_options', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('question_id')->nullable()->index();
                $table->string('title')->nullable();
                $table->unsignedBigInteger('image_id')->nullable();
                $table->string('d_pref', 20)->default('text')->nullable();
                $table->boolean('is_correct')->default(false)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->nullable();
            });
        }

        if (! Schema::hasTable('attempts')) {
            Schema::create('attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->nullable()->index();
                $table->unsignedBigInteger('quiz_id')->nullable()->index();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('reviewer_id')->nullable();
                $table->unsignedInteger('questions_limit')->nullable();
                $table->unsignedInteger('total_answered')->nullable();
                $table->decimal('total_scores', 7, 1)->nullable();
                $table->decimal('earned_scores', 7, 1)->nullable();
                $table->unsignedInteger('passing_percent')->nullable();
                $table->unsignedInteger('earned_percent')->nullable();
                $table->string('status')->nullable(); // started | finished
                $table->boolean('quiz_gradable')->default(false)->nullable();
                $table->boolean('is_reviewed')->default(false)->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->boolean('passed')->nullable();
                $table->string('time_remaining', 11)->nullable(); // "MM:SS"
                $table->timestamp('last_question_submitted_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'quiz_id']);
            });
        }

        if (! Schema::hasTable('answers')) {
            Schema::create('answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('quiz_id')->nullable();
                $table->unsignedBigInteger('question_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('attempt_id')->nullable()->index();
                $table->text('answer')->nullable();
                $table->string('q_type', 20)->nullable();
                $table->decimal('q_score', 5, 1)->nullable();
                $table->decimal('r_score', 5, 1)->nullable();
                $table->boolean('is_correct')->default(false)->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_banks');
    }
};
