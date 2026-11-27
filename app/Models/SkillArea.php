<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A topic area L&D tag paths with and people pick in the career finder. */
class SkillArea extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['active' => 'boolean'];

    public function name(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'bn' && trim((string) $this->name_bn) !== '' ? $this->name_bn : $this->name_en;
    }
}
