<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    use HasUid;

    protected $guarded = [];

    public $timestamps = false;
}
