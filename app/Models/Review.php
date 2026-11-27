<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $guarded = [];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->with('photo_query')->withDefault(fn ($user) => $user->forceFill(User::DELETED));
    }

    public function save_and_sync($data = [])
    {
        if (is_array($data) && count($data)) {
            $this->update($data);
        } else {
            $this->save();
        }

        $course = $this->course;

        // replies (review_id > 0) are answers from the course team, not ratings
        $ratings = $course->reviews()->where('review_id', 0)->get(['rating']);
        $ratingCount = $ratings->count();

        $ratingVal = '0.00';
        if ($ratingCount > 0) {
            $ratingVal = $ratings->sum('rating') / $ratingCount;
        }
        $one_star_count = $ratings->where('rating', 1)->count();
        $two_star_count = $ratings->where('rating', 2)->count();
        $three_star_count = $ratings->where('rating', 3)->count();
        $four_star_count = $ratings->where('rating', 4)->count();
        $five_star_count = $ratings->where('rating', 5)->count();

        $course->rating_value = $ratingVal;
        $course->rating_count = $ratingCount;
        $course->five_star_count = $five_star_count;
        $course->four_star_count = $four_star_count;
        $course->three_star_count = $three_star_count;
        $course->two_star_count = $two_star_count;
        $course->one_star_count = $one_star_count;

        $course->save();

        return $this;
    }
}
