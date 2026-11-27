<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Create an administrator, or promote an existing user and (re)set their password. */
class MakeAdmin extends Command
{
    protected $signature = 'lms:make-admin {email : E-mail address of the account}
                            {--name= : Name for a new account}
                            {--password= : Password to set (a random one is generated and printed if omitted)}';

    protected $description = 'Create or promote an administrator account and set its password';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->option('password') ?: Str::password(16, symbols: false);

        $user = User::where('email', $email)->first() ?? new User(['email' => $email, 'name' => $this->option('name') ?: 'Administrator']);

        $user->password = $password;
        $user->user_type = User::ROLE_ADMIN;
        $user->active_status = User::STATUS_ACTIVE;
        $user->first_login_success = true;
        $user->save();

        $this->info("Administrator {$email} is ready.");
        $this->line("Password: {$password}");

        return self::SUCCESS;
    }
}
