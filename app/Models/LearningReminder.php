<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningReminder extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['days' => 'array', 'last_sent_on' => 'date'];
    }
}
