<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\User;
use App\Support\Squiz;

/** A tile that opens SQuiz in a new tab. No numbers until the SQuiz data feed exists, so it never looks empty. */
class SquizWidget implements HomeWidget
{
    public function key(): string
    {
        return 'squiz';
    }

    public function data(User $user): ?array
    {
        return Squiz::enabled() ? ['url' => Squiz::url(), 'label' => Squiz::label(), 'text' => Squiz::description()] : null;
    }
}
