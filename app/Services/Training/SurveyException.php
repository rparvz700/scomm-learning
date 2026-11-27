<?php

namespace App\Services\Training;

use RuntimeException;

/** A survey action that was refused. $reason is a ui.sessions.survey_err_* key suffix. */
class SurveyException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
