<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The old HR API created every account with the same well known password ("abc123").
 * Anybody who knows an employee's e-mail address could therefore sign in as them until the
 * employee first logged in. This replaces that password with a random one; employees then
 * use "Forgot password" to choose their own.
 */
class InvalidateDefaultPasswords extends Command
{
    protected $signature = 'lms:invalidate-default-passwords
                            {--password=abc123 : The well known password to look for}
                            {--dry-run : Only count the affected accounts}';

    protected $description = 'Replace the legacy default password of never-used accounts with a random one';

    public function handle(): int
    {
        $default = (string) $this->option('password');
        $affected = 0;

        User::query()
            ->where(fn ($q) => $q->where('first_login_success', false)->orWhereNull('first_login_success'))
            ->chunkById(200, function ($users) use ($default, &$affected) {
                foreach ($users as $user) {
                    if (! Hash::check($default, $user->password)) {
                        continue;
                    }

                    $affected++;

                    if (! $this->option('dry-run')) {
                        $user->forceFill(['password' => Str::password(32), 'first_login_success' => false])->save();
                    }
                }
            });

        $this->info($affected.' account(s) '.($this->option('dry-run') ? 'still use' : 'used').' the default password'.($this->option('dry-run') ? '.' : ' and were reset.'));

        return self::SUCCESS;
    }
}
