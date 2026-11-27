<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;

class TrainingAttendance extends Model
{
    protected $table = 'training_session_attendance';

    protected $guarded = [];

    protected $casts = ['marked_at' => 'datetime'];
}
