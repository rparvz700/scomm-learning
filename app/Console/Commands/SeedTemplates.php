<?php

namespace App\Console\Commands;

use App\Services\Courses\StarterTemplates;
use Illuminate\Console\Command;

class SeedTemplates extends Command
{
    protected $signature = 'lms:seed-templates';

    protected $description = 'Install the starter course templates (compliance, onboarding, soft skills)';

    public function handle(StarterTemplates $templates): int
    {
        $this->info('Installed: '.$templates->install());

        return self::SUCCESS;
    }
}
