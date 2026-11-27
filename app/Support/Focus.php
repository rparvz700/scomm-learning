<?php

namespace App\Support;

/** The colour of a session's focus (Competence, Culture, ...) in calendars. Uses the theme's status tokens, so light and dark both work. */
class Focus
{
    public static function css(?string $focus): string
    {
        return match (true) {
            str_starts_with((string) $focus, 'Compet') => 'bg-info-bg text-info-text',
            str_starts_with((string) $focus, 'Cultur') => 'bg-success-bg text-success-text',
            str_starts_with((string) $focus, 'Leader') => 'bg-warning-bg text-warning-text',
            str_starts_with((string) $focus, 'Divers') => 'bg-danger-bg text-danger-text',
            default => 'bg-neutral-bg text-neutral-text',
        };
    }
}
