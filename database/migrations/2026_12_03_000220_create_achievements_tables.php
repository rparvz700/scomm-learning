<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Points ledger, earned badges and the "show my achievements" switch. Levels and streaks are computed, not stored. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_points')) {
            Schema::create('learning_points', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('source', 30);            // course | course_early | path | session | session_day | survey | quiz | streak_week
                $table->string('source_id', 40);
                $table->unsignedSmallInteger('points');
                $table->timestamp('awarded_at')->nullable();   // when the thing happened (kept for backfilled history)
                $table->timestamps();
                $table->unique(['user_id', 'source', 'source_id']);
                $table->index(['user_id', 'awarded_at']);
            });
        }

        if (! Schema::hasTable('user_badges')) {
            Schema::create('user_badges', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('badge_key', 40);
                $table->timestamp('awarded_at')->nullable();
                $table->timestamp('seen_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'badge_key']);
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'show_achievements')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('show_achievements')->default(true);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('learning_points');
        if (Schema::hasColumn('users', 'show_achievements')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('show_achievements'));
        }
    }
};
