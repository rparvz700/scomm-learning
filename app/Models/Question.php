<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasUid;

    protected $guarded = [];

    public $timestamps = false;

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order', 'asc');
    }

    public function getImageUrlAttribute()
    {
        return media_image_uri($this->media);
    }

    public function delete_sync()
    {
        $this->options()->delete();
        $this->delete();
    }
}
