<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\CareerGoal;
use App\Models\User;

/** An invitation to find a learning path, shown only to people who have not set a career goal yet. */
class CareerWidget implements HomeWidget
{
    public function key(): string
    {
        return 'career';
    }

    public function data(User $user): ?array
    {
        return CareerGoal::activeFor($user) ? null : [];
    }
}
