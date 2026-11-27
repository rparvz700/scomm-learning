<?php

namespace App\Events;

use App\Models\LearningRecord;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired once when a person completes a learning item (course now; sessions and surveys later). Notifications, certificates and reports listen. */
class LearningActivityCompleted
{
    use Dispatchable;

    public function __construct(public readonly LearningRecord $record) {}
}
