<?php

namespace App\Models\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A session announced to chosen people, with a cutoff, so they can show interest. */
class SessionAnnouncement extends Model
{
    protected $guarded = [];

    protected $casts = ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'published_at' => 'datetime', 'seats' => 'integer', 'key_areas' => 'array', 'notes' => 'array', 'lang_bn' => 'array'];

    /** @return BelongsTo<TrainingSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    /** @return HasMany<SessionAnnouncementAudience, $this> */
    public function audiences(): HasMany
    {
        return $this->hasMany(SessionAnnouncementAudience::class, 'announcement_id');
    }

    /** @return HasMany<SessionAnnouncementFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(SessionAnnouncementFile::class, 'announcement_id');
    }

    /** @return HasMany<SessionInterest, $this> */
    public function interests(): HasMany
    {
        return $this->hasMany(SessionInterest::class, 'announcement_id');
    }

    /** Open for people to register interest: published, past its opening time and before the cutoff. */
    public function isOpen(): bool
    {
        return $this->status === 'open' && (! $this->opens_at || $this->opens_at->lte(now())) && $this->closes_at->gt(now());
    }

    public function scopeOpenNow(Builder $query): Builder
    {
        return $query->where('status', 'open')->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', now()))->where('closes_at', '>', now());
    }

    public function seatsTaken(): int
    {
        return $this->interests()->where('status', 'approved')->count();
    }

    /** Seats still free, or null when there is no limit. */
    public function seatsLeft(): ?int
    {
        return $this->seats === null ? null : max(0, $this->seats - $this->seatsTaken());
    }

    /** Everybody the announcement is meant for: all active accounts, or the chosen companies, departments, designations and people. @return Builder<User> */
    public function audienceQuery(): Builder
    {
        $query = User::query()->where('active_status', User::STATUS_ACTIVE);
        if ($this->audience_mode !== 'selected') {
            return $query;
        }
        $rows = $this->audiences()->get()->groupBy('target_type');

        return $query->where(function (Builder $w) use ($rows) {
            $w->whereRaw('1 = 0');
            foreach ($rows as $type => $items) {
                $ids = $items->pluck('target_id')->all();
                match ($type) {
                    'company' => $w->orWhereIn('company_name', $ids),
                    'department' => $w->orWhereIn('department_id', $ids),
                    'designation' => $w->orWhereIn('designation_id', $ids),
                    'user' => $w->orWhereIn('id', $ids),
                    default => null,
                };
            }
        });
    }

    public function reaches(User $user): bool
    {
        return $this->audienceQuery()->whereKey($user->id)->exists();
    }
}
