<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBadge extends Model
{
    protected $guarded = [];

    protected $casts = ['awarded_at' => 'datetime', 'seen_at' => 'datetime'];
}
