<?php

namespace App\Services\Training;

use RuntimeException;

/** A check-in that was refused. The message is a ui.sessions.checkin_* key suffix, ready to translate. */
class CheckInException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
