<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The announcement owns its letter (greeting, introduction, lists, nomination link, closing, signature, contact, cover); speakers get a designation and bio. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_announcements', function (Blueprint $table) {
            $table->string('greeting', 120)->nullable();
            $table->text('intro')->nullable();
            $table->json('key_areas')->nullable();
            $table->json('notes')->nullable();
            $table->string('nomination_url', 500)->nullable();
            $table->string('nomination_label', 80)->nullable();
            $table->text('closing')->nullable();
            $table->string('signature', 255)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->unsignedBigInteger('cover_file_id')->nullable();
            $table->string('venue_note', 255)->nullable();
            $table->json('lang_bn')->nullable();
        });

        Schema::table('training_trainers', function (Blueprint $table) {
            $table->string('designation', 255)->nullable();
            $table->text('bio')->nullable();
        });

        Schema::create('session_speakers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id')->index();
            $table->unsignedBigInteger('trainer_id');
            $table->unsignedSmallInteger('position')->default(0);
            $table->unique(['session_id', 'trainer_id']);
        });

        // existing announcements keep reading well: the letter starts from the message and from the session's own text
        $lines = fn (?string $text) => collect(preg_split('/\R/u', (string) $text))->map(fn ($l) => trim((string) preg_replace('/^[\s•·\-–*]+/u', '', $l)))->filter()->values()->all();
        foreach (DB::table('session_announcements')->get() as $row) {
            $session = DB::table('training_sessions')->where('id', $row->session_id)->first();
            DB::table('session_announcements')->where('id', $row->id)->update([
                'intro' => $row->message ?: ($session->description ?? null),
                'key_areas' => $session && ($a = $lines($session->outline)) ? json_encode($a, JSON_UNESCAPED_UNICODE) : null,
                'notes' => $session && ($n = $lines($session->summary)) ? json_encode($n, JSON_UNESCAPED_UNICODE) : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_speakers');
        Schema::table('training_trainers', fn (Blueprint $table) => $table->dropColumn(['designation', 'bio']));
        Schema::table('session_announcements', fn (Blueprint $table) => $table->dropColumn(['greeting', 'intro', 'key_areas', 'notes', 'nomination_url', 'nomination_label', 'closing', 'signature', 'contact_name', 'contact_email', 'contact_phone', 'cover_file_id', 'venue_note', 'lang_bn']));
    }
};
