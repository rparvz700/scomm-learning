<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class LearningPath extends Model
{
    protected $guarded = [];

    protected $casts = ['prepares_for' => 'array', 'role_families' => 'array'];

    protected static function booted(): void
    {
        // a path is a learning item too, so it can be assigned, recorded and certified like a course
        static::saved(fn (self $path) => LearningItem::updateOrCreate(
            ['type' => LearningItem::TYPE_PATH, 'source_id' => $path->id],
            ['module' => 'paths', 'title' => $path->title, 'company' => $path->company ?: 'all', 'status' => $path->status],
        ));
        static::deleted(function (self $path) {
            $ids = LearningItem::where('type', LearningItem::TYPE_PATH)->where('source_id', $path->id)->pluck('id');
            LearningRecord::whereIn('learning_item_id', $ids)->delete();
            LearningAssignment::whereIn('learning_item_id', $ids)->delete();
            LearningItem::whereIn('id', $ids)->delete();
            LearningPathCourse::where('learning_path_id', $path->id)->delete();
        });
    }

    /** The skill areas this path is tagged with (career finder). @return \Illuminate\Database\Eloquent\Relations\BelongsToMany<SkillArea, $this> */
    public function skillAreas(): BelongsToMany
    {
        return $this->belongsToMany(SkillArea::class, 'learning_path_tags', 'learning_path_id', 'skill_area_id');
    }

    /** (Re)create the learning item of this path so it can be assigned and tracked. */
    public function touchItem(): LearningItem
    {
        return LearningItem::updateOrCreate(
            ['type' => LearningItem::TYPE_PATH, 'source_id' => $this->id],
            ['module' => 'paths', 'title' => $this->title, 'company' => $this->company ?: 'all', 'status' => $this->status],
        );
    }

    /** @return Collection<int, LearningPathCourse> */
    public function steps()
    {
        return LearningPathCourse::where('learning_path_id', $this->id)->orderBy('position')->get();
    }

    public function item(): ?LearningItem
    {
        return LearningItem::where('type', LearningItem::TYPE_PATH)->where('source_id', $this->id)->first();
    }
}
