<?php

namespace App\Models\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One person's interest in an announced session, and what L&D decided. */
class SessionInterest extends Model
{
    public const STATUSES = ['interested', 'approved', 'waitlisted', 'declined', 'withdrawn'];

    protected $guarded = [];

    protected $casts = ['decided_at' => 'datetime'];

    /** @return BelongsTo<SessionAnnouncement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(SessionAnnouncement::class, 'announcement_id');
    }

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
}
