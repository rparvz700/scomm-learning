<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training module (live sessions): sessions, their days, participants, attendance, trainers and the learning-impact survey data
 * imported from the former training-survey application. No foreign keys, like the rest of the schema; legacy_id keeps the old ids
 * so the importer can be run again without duplicating anything.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('training_trainers')) {
            Schema::create('training_trainers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable()->index();
                $table->string('institute')->nullable();
                $table->string('type', 20)->default('external');   // internal | external
                $table->unsignedBigInteger('user_id')->nullable()->index();   // portal account of an internal trainer
                $table->boolean('active')->default(true);
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_sessions')) {
            Schema::create('training_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('batch_no', 100)->nullable();
                $table->string('mode', 20)->default('offline');        // offline | online | hybrid
                $table->string('location')->nullable();
                $table->string('focus', 100)->nullable();              // Competence | Culture | Leadership | Diversity & Inclusion ...
                $table->text('description')->nullable();
                $table->text('outline')->nullable();
                $table->text('summary')->nullable();
                $table->unsignedBigInteger('trainer_id')->nullable()->index();
                $table->string('trainer_name')->nullable();            // as typed in the old application
                $table->dateTime('starts_at')->nullable()->index();
                $table->dateTime('ends_at')->nullable();
                $table->string('status', 20)->default('published');    // draft | published | cancelled
                $table->date('survey_start')->nullable();
                $table->date('survey_expiry')->nullable();
                $table->date('manager_survey_start')->nullable();
                $table->date('manager_survey_expiry')->nullable();
                $table->string('attendance_pin', 6)->nullable();
                $table->dateTime('pin_generated_at')->nullable();
                $table->unsignedInteger('pin_expiry_minutes')->nullable();
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_session_days')) {
            Schema::create('training_session_days', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->date('date');
                $table->time('starts_at')->nullable();
                $table->time('ends_at')->nullable();
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_session_participants')) {
            Schema::create('training_session_participants', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id');
                $table->unsignedBigInteger('user_id');
                $table->string('company', 50)->nullable();             // scomm | stl | ezone, as recorded when the person was added
                $table->string('source', 20)->default('import');       // import | manual | hr
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
                $table->unique(['session_id', 'user_id']);
                $table->index('user_id');
            });
        }

        if (! Schema::hasTable('training_session_attendance')) {
            Schema::create('training_session_attendance', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_day_id');
                $table->unsignedBigInteger('user_id');
                $table->string('method', 20)->default('manual');       // pin | manual | import
                $table->unsignedBigInteger('marked_by')->nullable();
                $table->timestamp('marked_at')->nullable();
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
                $table->unique(['session_day_id', 'user_id']);
                $table->index('user_id');
            });
        }

        if (! Schema::hasTable('training_kpis')) {
            Schema::create('training_kpis', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->decimal('weight', 5, 2)->default(0);
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_survey_questions')) {
            Schema::create('training_survey_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kpi_id')->index();
                $table->string('focus', 100)->nullable();              // the training category this question applies to
                $table->string('audience', 20)->default('participant');   // participant | manager
                $table->text('question');
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_survey_submissions')) {
            Schema::create('training_survey_submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();   // null when the e-mail has no portal account
                $table->string('email')->index();
                $table->string('audience', 20)->default('participant');       // participant | manager
                $table->string('status', 20)->default('pending');             // pending | submitted | not_attended
                $table->timestamp('submitted_at')->nullable();
                $table->decimal('average_index', 5, 2)->nullable();
                $table->json('kpi_scores')->nullable();
                $table->text('open_text')->nullable();
                $table->timestamp('mail_sent_at')->nullable();
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
                $table->unique(['session_id', 'email', 'audience']);
            });
        }

        if (! Schema::hasTable('training_survey_answers')) {
            Schema::create('training_survey_answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('submission_id')->index();
                $table->unsignedBigInteger('question_id');
                $table->text('answer');
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
                $table->unique(['submission_id', 'question_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['training_survey_answers', 'training_survey_submissions', 'training_survey_questions', 'training_kpis', 'training_session_attendance', 'training_session_participants', 'training_session_days', 'training_sessions', 'training_trainers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
