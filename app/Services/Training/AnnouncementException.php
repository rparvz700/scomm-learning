<?php

namespace App\Services\Training;

use RuntimeException;

/** A refused interest or decision. The message is a ui.ann.err_* key suffix, ready to translate. */
class AnnouncementException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
