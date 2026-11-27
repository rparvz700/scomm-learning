<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CourseTemplate extends Model
{
    protected $guarded = [];

    /** Templates a user may use: global ones, their company's, and their own. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->where('scope', 'global')
            ->orWhere(fn ($w) => $w->where('scope', 'company')->where('company', $user->company_name))
            ->orWhere('user_id', $user->id));
    }

    /** @return array<string, mixed> */
    public function document(): array
    {
        return json_decode($this->snapshot, true) ?: [];
    }
}
