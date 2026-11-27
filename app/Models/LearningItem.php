<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LearningItem extends Model
{
    public const TYPE_COURSE = 'course';

    public const TYPE_PATH = 'path';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['mandatory' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->uid ??= (string) Str::uuid());
    }

    public function records(): HasMany
    {
        return $this->hasMany(LearningRecord::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LearningAssignment::class);
    }

    /** The registry row of a course (created on demand). */
    public static function forCourse(Course $course): self
    {
        return static::updateOrCreate(
            ['type' => self::TYPE_COURSE, 'source_id' => $course->id],
            [
                'module' => 'courses',
                'title' => (string) $course->title,
                'company' => $course->company ?: 'all',
                'status' => match ((int) $course->status) {
                    1 => 'published',
                    3, 4 => 'archived',
                    default => 'draft',
                },
            ],
        );
    }
}
