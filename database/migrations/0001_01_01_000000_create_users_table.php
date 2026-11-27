<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline schema. Every create is guarded with hasTable() so the migration set can
 * also be "run" against the existing production database (restored from
 * learning_mng_system.sql) without touching it; the 2026_11_01_000060 migration then
 * upgrades the legacy tables in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable()->unique();
                $table->string('emp_id', 100)->nullable()->index();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('gender', 20)->nullable();
                $table->string('company_name')->nullable()->default('scomm')->index();
                $table->unsignedInteger('country_id')->nullable();
                $table->string('address')->nullable();
                $table->string('address_2')->nullable();
                $table->string('city')->nullable();
                $table->string('zip_code', 50)->nullable();
                $table->string('postcode')->nullable();
                $table->string('website')->nullable();
                $table->string('phone')->nullable();
                $table->text('about_me')->nullable();
                $table->date('date_of_birth')->nullable();
                $table->unsignedInteger('photo')->nullable();
                $table->string('job_title')->nullable();
                $table->text('options')->nullable();
                $table->string('user_type')->nullable()->index(); // admin | instructor | student
                $table->tinyInteger('active_status')->default(0)->nullable(); // 0 pending, 1 active, 2 blocked
                $table->boolean('first_login_success')->default(false)->nullable(); // false => must change password
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
