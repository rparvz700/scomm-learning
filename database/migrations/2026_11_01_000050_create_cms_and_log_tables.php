<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pages and blog posts (type = page | post)
        if (! Schema::hasTable('posts')) {
            Schema::create('posts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('title')->nullable();
                $table->string('slug')->nullable()->index();
                $table->longText('post_content')->nullable();
                $table->unsignedBigInteger('feature_image')->nullable();
                $table->string('type', 20)->nullable()->index();
                $table->string('status', 20)->nullable();
                $table->timestamps();
            });
        }

        // Successful web logins (legacy name: user_access_log_table, renamed by migration 000060).
        if (! Schema::hasTable('user_access_logs') && ! Schema::hasTable('user_access_log_table')) {
            Schema::create('user_access_logs', function (Blueprint $table) {
                $table->id();
                $table->string('email')->nullable()->index();
                $table->string('ip_address', 100)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_access_logs');
        Schema::dropIfExists('posts');
    }
};
