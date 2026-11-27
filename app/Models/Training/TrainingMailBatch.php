<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingMailBatch extends Model
{
    protected $guarded = [];

    protected $casts = ['sent_at' => 'datetime'];

    /** @return HasMany<TrainingMailMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TrainingMailMessage::class, 'batch_id');
    }
}
