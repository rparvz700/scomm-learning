<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSessionDay extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    /** @return HasMany<TrainingAttendance, $this> */
    public function attendance(): HasMany
    {
        return $this->hasMany(TrainingAttendance::class, 'session_day_id');
    }
}
