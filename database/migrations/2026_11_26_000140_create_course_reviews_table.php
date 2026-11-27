<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Audit trail of the publish approval workflow: who submitted a course, who approved or sent it back, and why. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_reviews')) {
            return;
        }

        Schema::create('course_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('decision', 20);          // submitted | approved | rejected
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_reviews');
    }
};
