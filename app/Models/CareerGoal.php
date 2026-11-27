<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person's career goal and the answers behind it (private unless they share it with their manager). */
class CareerGoal extends Model
{
    protected $guarded = [];

    protected $casts = ['skill_area_ids' => 'array', 'share_with_manager' => 'boolean'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LearningPath, $this> */
    public function path(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class, 'chosen_path_id');
    }

    /** The person's current goal, if they have saved one. */
    public static function activeFor(User $user): ?self
    {
        return static::where('user_id', $user->id)->where('status', 'active')->latest('id')->first();
    }

    /** The unfinished answers of the finder, created on first use. */
    public static function draftFor(User $user): self
    {
        $draft = static::where('user_id', $user->id)->where('status', 'draft')->first();
        if ($draft) {
            return $draft;
        }
        $current = static::activeFor($user);

        return static::create(['user_id' => $user->id, 'status' => 'draft'] + ($current ? $current->only(['role_family', 'experience', 'direction', 'skill_area_ids', 'weekly_hours', 'goal_type', 'share_with_manager']) : []));
    }
}
