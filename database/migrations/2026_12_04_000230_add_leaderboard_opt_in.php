<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Taking part in the Home leaderboard is a choice: off until the person turns it on. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'show_on_leaderboard')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('show_on_leaderboard')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'show_on_leaderboard')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('show_on_leaderboard'));
        }
    }
};
