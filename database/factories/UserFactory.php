<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'user_type' => User::ROLE_STUDENT,
            'active_status' => User::STATUS_ACTIVE,
            'first_login_success' => true,
            'company_name' => 'scomm',
        ];
    }

    public function admin(): static
    {
        return $this->state(['user_type' => User::ROLE_ADMIN]);
    }

    public function instructor(): static
    {
        return $this->state(['user_type' => User::ROLE_INSTRUCTOR]);
    }

    public function blocked(): static
    {
        return $this->state(['active_status' => User::STATUS_BLOCKED]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(['first_login_success' => false]);
    }
}
