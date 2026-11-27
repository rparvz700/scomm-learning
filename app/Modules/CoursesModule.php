<?php

namespace App\Modules;

use App\Contracts\LearningModule;
use App\Models\User;

/** The built-in Courses module. Its screens are linked from the shell's fixed navigation, so it adds no extra entries. */
class CoursesModule implements LearningModule
{
    public function key(): string
    {
        return 'courses';
    }

    public function name(): string
    {
        return __('ui.nav.browse');
    }

    public function navigation(User $user): array
    {
        return [];
    }

    public function manageItems(User $user): array
    {
        return [];   // the course tools are core items in App\Support\Navigation
    }

    public function itemTypes(): array
    {
        return ['course', 'path'];
    }
}
