<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;

class SessionAnnouncementAudience extends Model
{
    public $timestamps = false;

    protected $table = 'session_announcement_audiences';

    protected $guarded = [];
}
