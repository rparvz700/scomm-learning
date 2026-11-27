<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseVersion extends Model
{
    protected $guarded = [];

    /** @return array<string, mixed> the exported document stored in this version */
    public function document(): array
    {
        return json_decode($this->snapshot, true) ?: [];
    }
}
