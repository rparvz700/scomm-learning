<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row of the points ledger: why a person has the points they have. */
class LearningPoint extends Model
{
    protected $guarded = [];

    protected $casts = ['awarded_at' => 'datetime'];
}
