<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The career goal finder: skill areas, career tags on paths, each person's goal and the demand L&D cannot yet serve. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_areas', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_en', 120);
            $table->string('name_bn', 120)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
        });

        Schema::create('learning_path_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('learning_path_id');
            $table->unsignedBigInteger('skill_area_id');
            $table->primary(['learning_path_id', 'skill_area_id']);
        });

        Schema::table('learning_paths', function (Blueprint $table) {
            $table->string('level', 20)->nullable();
            $table->json('prepares_for')->nullable();
            $table->json('role_families')->nullable();
            $table->unsignedSmallInteger('estimated_hours')->nullable();
        });

        Schema::create('career_goals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('role_family', 30)->nullable();
            $table->string('experience', 10)->nullable();
            $table->string('direction', 20)->nullable();
            $table->json('skill_area_ids')->nullable();
            $table->string('weekly_hours', 5)->nullable();
            $table->string('goal_type', 10)->nullable();
            $table->unsignedBigInteger('chosen_path_id')->nullable();
            $table->string('status', 15)->default('draft');         // draft | active | achieved | dropped
            $table->boolean('share_with_manager')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('career_demand', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('direction', 20)->nullable();
            $table->string('role_family', 30)->nullable();
            $table->json('skill_area_ids')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $now = now();
        $areas = ['data' => ['Data and Excel', 'ডেটা ও এক্সেল'], 'communication' => ['Communication', 'যোগাযোগ'], 'leadership' => ['Leadership and management', 'নেতৃত্ব ও ব্যবস্থাপনা'], 'customer' => ['Customer care', 'গ্রাহকসেবা'],
            'projects' => ['Project management', 'প্রকল্প ব্যবস্থাপনা'], 'digital' => ['Digital skills', 'ডিজিটাল দক্ষতা'], 'compliance' => ['Compliance and safety', 'আইন মানা ও নিরাপত্তা'], 'finance' => ['Finance basics', 'অর্থের মৌলিক বিষয়'],
            'sales' => ['Sales', 'বিক্রয়'], 'technical' => ['Technical skills', 'কারিগরি দক্ষতা']];
        $position = 0;
        foreach ($areas as $slug => [$en, $bn]) {
            DB::table('skill_areas')->insert(['slug' => $slug, 'name_en' => $en, 'name_bn' => $bn, 'position' => ++$position, 'active' => true]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('career_demand');
        Schema::dropIfExists('career_goals');
        Schema::table('learning_paths', fn (Blueprint $table) => $table->dropColumn(['level', 'prepares_for', 'role_families', 'estimated_hours']));
        Schema::dropIfExists('learning_path_tags');
        Schema::dropIfExists('skill_areas');
    }
};
