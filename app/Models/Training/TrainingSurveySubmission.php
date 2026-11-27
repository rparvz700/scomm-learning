<?php

namespace App\Models\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSurveySubmission extends Model
{
    public const PENDING = 'pending';

    public const SUBMITTED = 'submitted';

    public const NOT_ATTENDED = 'not_attended';

    protected $guarded = [];

    protected $casts = ['submitted_at' => 'datetime', 'mail_sent_at' => 'datetime', 'average_index' => 'float', 'kpi_scores' => 'array'];

    /** @return BelongsTo<TrainingSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }

    /** @return HasMany<TrainingSurveyAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(TrainingSurveyAnswer::class, 'submission_id');
    }

    public function isDone(): bool
    {
        return $this->status !== self::PENDING;
    }
}
