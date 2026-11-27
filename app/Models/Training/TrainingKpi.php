<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingKpi extends Model
{
    protected $guarded = [];

    protected $casts = ['weight' => 'float'];

    /** @return HasMany<TrainingSurveyQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(TrainingSurveyQuestion::class, 'kpi_id');
    }
}
