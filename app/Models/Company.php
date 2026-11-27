<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = ['slug', 'name', 'external_ref', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /** Users keep the company as a code string (users.company_name), which is the stable key across the portal. */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'company_name', 'slug');
    }
}
