<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Courses carry skill-area tags of their own, so the career finder can suggest a single course even when it is in no path. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_skill_areas', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('skill_area_id');
            $table->primary(['course_id', 'skill_area_id']);
        });

        // many books and short reads are about habits, mindset and getting things done
        if (! DB::table('skill_areas')->where('slug', 'personal')->exists()) {
            DB::table('skill_areas')->insert(['slug' => 'personal', 'name_en' => 'Personal effectiveness', 'name_bn' => 'ব্যক্তিগত দক্ষতা', 'position' => (int) DB::table('skill_areas')->max('position') + 1, 'active' => true]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_skill_areas');
        DB::table('skill_areas')->where('slug', 'personal')->delete();
    }
};
