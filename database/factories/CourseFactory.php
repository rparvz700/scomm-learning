<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'user_id' => User::factory()->instructor(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'short_description' => fake()->sentence(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'status' => 1,
            'company' => 'all',
            'require_enroll' => true,
            'require_login' => true,
            'require_approval' => false,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 0]);
    }

    public function requiresApproval(): static
    {
        return $this->state(['require_approval' => true]);
    }

    /** Attach the course author as instructor (the pivot every permission check reads). */
    public function configure(): static
    {
        return $this->afterCreating(function (Course $course) {
            if ($course->user_id) {
                $course->instructors()->syncWithoutDetaching([$course->user_id => ['added_at' => now()]]);
            }
        });
    }
}
