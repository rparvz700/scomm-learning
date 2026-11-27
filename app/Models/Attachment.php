<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function belongs_item(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'belongs_course_id');
    }
}
