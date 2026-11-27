<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * @property string|null $uid
 *
 * Gives a record a stable UUID (column "uid") the moment it is created; exports and imports match on it.
 */
trait HasUid
{
    protected static function bootHasUid(): void
    {
        static::creating(function ($model) {
            $model->uid ??= (string) Str::uuid();
        });
    }
}
