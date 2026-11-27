<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;

class TrainingTrainer extends Model
{
    protected $guarded = [];

    protected $casts = ['active' => 'boolean'];
}
