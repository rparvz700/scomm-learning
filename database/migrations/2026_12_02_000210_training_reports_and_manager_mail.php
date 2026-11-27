<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mandatory sessions, and the monthly "who from your team is in a session" e-mails to managers (batches, messages, exclusions). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('training_sessions') && ! Schema::hasColumn('training_sessions', 'mandatory')) {
            Schema::table('training_sessions', function (Blueprint $table) {
                $table->boolean('mandatory')->default(false)->after('status');
            });
        }

        if (! Schema::hasTable('training_mail_batches')) {
            Schema::create('training_mail_batches', function (Blueprint $table) {
                $table->id();
                $table->string('month', 7)->index();                    // Y-m
                $table->string('status', 20)->default('draft');         // draft | sent | discarded
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_mail_messages')) {
            Schema::create('training_mail_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedBigInteger('manager_id')->nullable();
                $table->string('email');
                $table->string('name')->nullable();
                $table->json('items');                                  // [{session_id, title, dates, location, people: [names]}]
                $table->string('status', 20)->default('pending');       // pending | sent | skipped | failed
                $table->string('note')->nullable();                     // why skipped / the error
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_mail_exclusions')) {
            Schema::create('training_mail_exclusions', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('name')->nullable();
                $table->string('reason')->nullable();
                $table->boolean('active')->default(true);
                $table->unsignedBigInteger('legacy_id')->nullable()->unique();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['training_mail_exclusions', 'training_mail_messages', 'training_mail_batches'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasColumn('training_sessions', 'mandatory')) {
            Schema::table('training_sessions', fn (Blueprint $table) => $table->dropColumn('mandatory'));
        }
    }
};
