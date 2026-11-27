<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Course announcements, personal learning reminders and lesson bookmarks (the "learning tools" of a course). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('course_announcements')) {
            Schema::create('course_announcements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('title');
                $table->text('body');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('learning_reminders')) {
            Schema::create('learning_reminders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('course_id');
                $table->json('days');                       // ISO weekdays 1 (Mon) .. 7 (Sun)
                $table->string('at', 5)->default('09:00');  // HH:MM, portal time zone
                $table->date('last_sent_on')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'course_id']);
            });
        }

        if (! Schema::hasTable('lecture_bookmarks')) {
            Schema::create('lecture_bookmarks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('content_id');
                $table->unsignedBigInteger('course_id')->index();
                $table->timestamps();
                $table->unique(['user_id', 'content_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lecture_bookmarks');
        Schema::dropIfExists('learning_reminders');
        Schema::dropIfExists('course_announcements');
    }
};
