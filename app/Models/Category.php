<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Category extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    public function scopeParent($query)
    {
        return $query->where('category_id', 0)->orWhere('category_id', null);
    }

    public function courses()
    {
        $foreignKey = 'category_id';
        if (! $this->step) {
            $foreignKey = 'parent_category_id';
        } elseif ($this->step == 1) {
            $foreignKey = 'second_category_id';
        }

        return $this->hasMany(Course::class, $foreignKey)->publish()->orderBy('created_at', 'desc');
    }

    /**
     * @return string
     */
    public function categoryNameParent()
    {
        $parent_id = $this->category_id;
        $category_name = '';

        if ($parent_id) {
            $parent_category_names = [];
            while ($parent_id) {
                $category = DB::table('categories')->whereId($parent_id)->first();
                $parent_id = $category->category_id;
                $parent_category_names[] = $category->category_name;
            }
            // krsort($parent_category_names);
            $category_name .= ' → '.implode(' → ', $parent_category_names);
        }

        return $category_name;
    }

    public function getCategoryNameParent()
    {
        $category_name = $this->category_name.$this->categoryNameParent();

        return $category_name;
    }

    public function sub_categories(): HasMany
    {
        return $this->hasMany(Category::class, 'category_id', 'id');
    }

    public function parent_category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function getBgColorAttribute()
    {
        $bg_color = '#175'.substr(md5($this->category_name), 0, 3);

        return $bg_color;
    }

    /** Top level categories with their sub categories for the site navigation (cached, flushed on any change). */
    public static function navigation()
    {
        return Cache::remember('lms.nav_categories', 600, fn () => static::whereStep(0)->with('sub_categories')->orderBy('category_name')->get());
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget('lms.nav_categories');
        static::saved($flush);
        static::deleted($flush);
    }
}
