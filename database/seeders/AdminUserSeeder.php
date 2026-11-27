<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first administrator from ADMIN_EMAIL / ADMIN_PASSWORD (.env).
 * Without ADMIN_PASSWORD a random one is generated and printed once.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');

        if (! $email || User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        $admin = new User(['name' => env('ADMIN_NAME', 'Administrator'), 'email' => $email]);
        $admin->password = $password;
        $admin->user_type = User::ROLE_ADMIN;
        $admin->active_status = User::STATUS_ACTIVE;
        $admin->first_login_success = true;
        $admin->save();

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Administrator {$email} created with password: {$password}");
        }
    }
}
