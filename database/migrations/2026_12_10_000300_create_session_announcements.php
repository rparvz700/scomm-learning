<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Announce a session to chosen people so they can show interest; L&D approves them (hard seat limit) or keeps them waiting for a later batch. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_announcements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id')->unique();   // one announcement per session; a later batch is a new session with its own
            $table->text('message')->nullable();
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at');                        // the cutoff, in the portal time zone
            $table->string('status', 20)->default('draft');       // draft | open | cancelled
            $table->string('audience_mode', 20)->default('everyone');   // everyone | selected
            $table->unsignedInteger('seats')->nullable();         // hard limit on approved people; empty = no limit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'closes_at']);
        });

        Schema::create('session_announcement_audiences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('announcement_id')->index();
            $table->string('target_type', 20);                    // company | department | designation | user
            $table->string('target_id', 50);
        });

        Schema::create('session_announcement_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('announcement_id')->index();
            $table->string('name');
            $table->string('path');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('mime', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('session_interests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->unsignedBigInteger('session_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('status', 20)->default('interested');  // interested | approved | waitlisted | declined | withdrawn
            $table->text('note')->nullable();                     // from the person
            $table->text('lnd_note')->nullable();                 // from L&D, shown to the person
            $table->string('source', 20)->default('self');        // self | lnd | pool
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['announcement_id', 'user_id']);
            $table->index(['announcement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_interests');
        Schema::dropIfExists('session_announcement_files');
        Schema::dropIfExists('session_announcement_audiences');
        Schema::dropIfExists('session_announcements');
    }
};
