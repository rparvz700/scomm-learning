<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Set by LearnerFeed when it loads records for a screen: the course (for course items), and for assigned work the due date and its flags.
 *
 * @property-read Course|null $course
 * @property-read Carbon|null $due_at
 * @property-read bool $overdue
 * @property-read int|null $days_left
 */
class LearningRecord extends Model
{
    public const NOT_STARTED = 'not_started';

    public const IN_PROGRESS = 'in_progress';

    public const COMPLETED = 'completed';

    public const EXPIRED = 'expired';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'score' => 'float'];
    }

    /** @return BelongsTo<LearningItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LearningItem::class, 'learning_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }
}
