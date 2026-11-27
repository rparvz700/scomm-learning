<?php

namespace App\Models\Training;

use Illuminate\Database\Eloquent\Model;

/** A document L&D attaches to an announcement; it travels with the e-mail and can be downloaded by the people it reaches. */
class SessionAnnouncementFile extends Model
{
    protected $table = 'session_announcement_files';

    protected $guarded = [];
}
