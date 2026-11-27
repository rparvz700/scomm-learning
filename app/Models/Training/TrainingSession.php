<?php

namespace App\Models\Training;

use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A live training session (classroom, online or hybrid). Registered as a learning item so it is assigned, recorded and shown like any other learning. */
class TrainingSession extends Model
{
    public const MODULE = 'training';

    public const TYPE = 'session';

    protected $guarded = [];

    protected $hidden = ['attendance_pin'];

    protected $casts = ['mandatory' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'pin_generated_at' => 'datetime', 'survey_start' => 'date', 'survey_expiry' => 'date', 'manager_survey_start' => 'date', 'manager_survey_expiry' => 'date'];

    protected static function booted(): void
    {
        static::saved(fn (self $session) => $session->touchItem());
        static::deleted(function (self $session) {
            $ids = LearningItem::where('type', self::TYPE)->where('source_id', $session->id)->pluck('id');
            LearningRecord::whereIn('learning_item_id', $ids)->delete();
            LearningItem::whereIn('id', $ids)->delete();
            TrainingAttendance::whereIn('session_day_id', $session->days()->pluck('id'))->delete();
            $session->days()->delete();
            $session->participants()->delete();
        });
    }

    /** @return HasMany<TrainingSessionDay, $this> */
    public function days(): HasMany
    {
        return $this->hasMany(TrainingSessionDay::class, 'session_id')->orderBy('date')->orderBy('starts_at');
    }

    /** @return HasMany<TrainingParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class, 'session_id');
    }

    /** The speakers shown on the announcement letter, in the order L&D set. @return BelongsToMany<TrainingTrainer, $this> */
    public function speakers(): BelongsToMany
    {
        return $this->belongsToMany(TrainingTrainer::class, 'session_speakers', 'session_id', 'trainer_id')->withPivot('position')->orderByPivot('position');
    }

    /** @return BelongsTo<TrainingTrainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(TrainingTrainer::class, 'trainer_id');
    }

    /** Sessions the person takes part in. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->whereIn('id', TrainingParticipant::where('user_id', $user->id)->select('session_id'));
    }

    /**
     * What this person may see in lists: L&D sees everything (drafts too); everybody else only published sessions they take part in or run.
     * $mineOnly narrows even L&D to their own.
     */
    public function scopeVisibleTo(Builder $query, User $user, bool $mineOnly = false): Builder
    {
        $manager = $user->can('sessions.manage');

        return $query
            ->when(! $manager, fn ($q) => $q->where('status', '!=', 'draft'))
            ->when($mineOnly || ! $manager, fn ($q) => $q->where(fn ($q) => $q->whereIn('id', TrainingParticipant::where('user_id', $user->id)->select('session_id'))->orWhereIn('trainer_id', TrainingTrainer::where('user_id', $user->id)->select('id'))));
    }

    /** Is this person the trainer L&D assigned to the session? */
    public function isTrainedBy(User $user): bool
    {
        return $this->trainer_id && TrainingTrainer::where('id', $this->trainer_id)->where('user_id', $user->id)->exists();
    }

    /** (Re)create the learning item of this session. */
    public function touchItem(): LearningItem
    {
        return LearningItem::updateOrCreate(
            ['type' => self::TYPE, 'source_id' => $this->id],
            ['module' => self::MODULE, 'title' => (string) $this->title, 'company' => 'all', 'mandatory' => (bool) $this->mandatory, 'status' => $this->status === 'cancelled' ? 'archived' : $this->status],
        );
    }

    public function item(): ?LearningItem
    {
        return LearningItem::where('type', self::TYPE)->where('source_id', $this->id)->first();
    }

    /**
     * Bring the learning record of one participant in line with their attendance: attended every day = completed, some days = in progress.
     * A session without recorded days cannot be completed through attendance (it keeps whatever the record already says).
     */
    public function syncRecord(int $userId): ?LearningRecord
    {
        $item = $this->item() ?? $this->touchItem();
        $dayIds = $this->days()->pluck('id');
        $attended = $dayIds->isEmpty() ? 0 : TrainingAttendance::where('user_id', $userId)->whereIn('session_day_id', $dayIds)->distinct()->count('session_day_id');

        $record = LearningRecord::firstOrNew(['user_id' => $userId, 'learning_item_id' => $item->id]);
        if ($dayIds->isEmpty()) {
            $record->status ??= LearningRecord::NOT_STARTED;
        } elseif ($attended >= $dayIds->count()) {
            $record->status = LearningRecord::COMPLETED;
            $record->progress = 100;
            $record->started_at ??= now();
            $record->completed_at ??= TrainingAttendance::where('user_id', $userId)->whereIn('session_day_id', $dayIds)->max('marked_at') ?: now();
        } elseif ($attended > 0) {
            $record->status = LearningRecord::IN_PROGRESS;
            $record->progress = (int) floor($attended * 100 / $dayIds->count());
            $record->started_at ??= now();
            $record->completed_at = null;
        } else {
            $record->status = LearningRecord::NOT_STARTED;
            $record->progress = 0;
        }
        $record->save();

        return $record;
    }

    /** Per-day attendance of one person: [day id => true]. @return array<int, bool> */
    public function attendedDays(int $userId): array
    {
        return TrainingAttendance::where('user_id', $userId)->whereIn('session_day_id', $this->days()->pluck('id'))->pluck('session_day_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }
}
