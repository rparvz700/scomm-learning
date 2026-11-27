<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reusable course shapes: a stored summit-course document with a scope (global / company / personal). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_templates')) {
            return;
        }

        Schema::create('course_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('scope', 20)->default('personal');      // global | company | personal
            $table->string('company', 50)->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->longText('snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_templates');
    }
};
