<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\Course;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Str;

/** A few good things people said about courses: 4 or 5 stars, long enough to mean something, approved, and enough of them to be worth a section. */
class ReviewsWidget implements HomeWidget
{
    public function key(): string
    {
        return 'reviews';
    }

    public function data(User $user): ?array
    {
        $companies = array_filter([$user->company_name, 'all']);
        $reviews = Review::with('user')->where('review_id', 0)->where('status', 1)->where('rating', '>=', (int) config('home.review_min_rating', 4))
            ->whereRaw('length(review) >= ?', [(int) config('home.review_min_length', 40)])
            ->whereIn('course_id', Course::publish()->whereIn('company', $companies)->select('id'))
            ->orderByDesc('rating')->orderByDesc('created_at')->limit((int) config('home.review_count', 3))->get();
        if ($reviews->count() < (int) config('home.review_count', 3)) {
            return null;
        }
        $courses = Course::whereIn('id', $reviews->pluck('course_id'))->get(['id', 'title', 'slug'])->keyBy('id');

        $items = [];
        foreach ($reviews as $r) {
            if (isset($courses[$r->course_id])) {
                $items[] = ['rating' => (int) $r->rating, 'text' => Str::limit(trim(strip_tags((string) $r->review)), 220), 'by' => LeaderboardWidget::shortName((string) $r->user->name), 'course' => $courses[$r->course_id]];
            }
        }

        return ['items' => $items];
    }
}
