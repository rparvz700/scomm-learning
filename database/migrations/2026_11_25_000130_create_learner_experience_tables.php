<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Player state (resume position, personal notes) and certificates with a public verification code. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lecture_progress')) {
            Schema::create('lecture_progress', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('content_id');
                $table->unsignedBigInteger('course_id')->index();
                $table->unsignedInteger('position')->default(0);   // seconds
                $table->unsignedInteger('duration')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'content_id']);
            });
        }

        if (! Schema::hasTable('lecture_notes')) {
            Schema::create('lecture_notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('content_id');
                $table->unsignedInteger('position')->default(0);   // seconds into the video
                $table->text('body');
                $table->timestamps();
                $table->index(['user_id', 'content_id']);
            });
        }

        if (! Schema::hasTable('certificates')) {
            Schema::create('certificates', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();               // printed on the PDF, used on /verify/{code}
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('learning_item_id')->index();
                $table->string('holder_name');                      // frozen at issue time
                $table->string('title');                            // frozen at issue time
                $table->timestamp('issued_at');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'learning_item_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('lecture_notes');
        Schema::dropIfExists('lecture_progress');
    }
};
