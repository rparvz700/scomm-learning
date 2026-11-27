<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complete extends Model
{
    protected $guarded = [];

    protected $casts = ['completed_at' => 'datetime'];

    public $timestamps = false;
}
