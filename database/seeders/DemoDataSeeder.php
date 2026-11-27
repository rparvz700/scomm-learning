<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Content;
use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Local development data: one account per role, a category and a small sample course. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $instructor = $this->user('instructor@demo.test', 'Demo Instructor', User::ROLE_INSTRUCTOR);
        $this->user('student@demo.test', 'Demo Student', User::ROLE_STUDENT);
        $this->user('admin@demo.test', 'Demo Admin', User::ROLE_ADMIN);

        $parent = Category::firstOrCreate(['slug' => 'compliance'], ['category_name' => 'Compliance', 'category_id' => 0, 'step' => 0, 'status' => 1]);
        $topic = Category::firstOrCreate(['slug' => 'code-of-conduct'], ['category_name' => 'Code of Conduct', 'category_id' => $parent->id, 'step' => 1, 'status' => 1]);

        if (Course::where('slug', 'code-of-conduct-basics')->exists()) {
            return;
        }

        $course = Course::create([
            'user_id' => $instructor->id,
            'title' => 'Code of Conduct Basics',
            'slug' => 'code-of-conduct-basics',
            'short_description' => 'A short introduction to our Code of Conduct.',
            'description' => '<p>Learn what we expect from everyone at the company.</p>',
            'category_id' => $topic->id,
            'second_category_id' => $parent->id,
            'parent_category_id' => 0,
            'status' => 1,
            'company' => 'all',
            'require_enroll' => true,
            'require_login' => true,
            'published_at' => now(),
        ]);
        $course->instructors()->attach($instructor->id, ['added_at' => now()]);

        $section = Section::create(['course_id' => $course->id, 'section_name' => 'Getting started', 'sort_order' => 1]);
        foreach (['Welcome', 'Our values'] as $i => $title) {
            Content::create([
                'user_id' => $instructor->id,
                'course_id' => $course->id,
                'section_id' => $section->id,
                'title' => $title,
                'slug' => unique_slug($title, 'Content'),
                'text' => "<p>{$title}</p>",
                'item_type' => 'lecture',
                'status' => 1,
                'sort_order' => $i + 1,
            ]);
        }
        $course->sync_everything();
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::where('email', $email)->first() ?? tap(new User(['name' => $name, 'email' => $email]), function (User $user) use ($role) {
            $user->password = 'password';
            $user->user_type = $role;
            $user->active_status = User::STATUS_ACTIVE;
            $user->first_login_success = true;
            $user->save();
        });
    }
}
