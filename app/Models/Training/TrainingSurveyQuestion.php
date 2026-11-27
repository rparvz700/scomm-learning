<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSurveyQuestion extends Model
{
    public const PARTICIPANT = 'participant';

    public const MANAGER = 'manager';

    protected $guarded = [];

    /** @return BelongsTo<TrainingKpi, $this> */
    public function kpi(): BelongsTo
    {
        return $this->belongsTo(TrainingKpi::class, 'kpi_id');
    }

    /** @return HasMany<TrainingSurveyAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(TrainingSurveyAnswer::class, 'question_id');
    }
}
