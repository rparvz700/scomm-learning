<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;

class TrainingMailMessage extends Model
{
    protected $guarded = [];

    protected $casts = ['items' => 'array', 'sent_at' => 'datetime'];
}
