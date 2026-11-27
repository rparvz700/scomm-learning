<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\Course;
use App\Models\Enroll;
use App\Models\LearningItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** The courses people are joining right now (or the newest ones when it is quiet). One row, nothing else. */
class TrendingWidget implements HomeWidget
{
    public function key(): string
    {
        return 'trending';
    }

    public function data(User $user): ?array
    {
        $companies = array_filter([$user->company_name, 'all']);
        $ids = Cache::remember('home-trending:'.implode('-', $companies), (int) config('home.cache_seconds', 300), function () use ($companies) {
            $visible = Course::publish()->whereIn('company', $companies)->select('id');
            $trending = Enroll::where('status', 'success')->where('enrolled_at', '>=', now()->subDays((int) config('home.trending_days', 14)))->whereIn('course_id', $visible)
                ->selectRaw('course_id, count(*) as n')->groupBy('course_id')->orderByDesc('n')->limit((int) config('home.trending_count', 8))->pluck('course_id');

            return $trending->count() >= 4 ? $trending->all() : Course::publish()->whereIn('company', $companies)->orderByDesc('created_at')->limit((int) config('home.trending_count', 8))->pluck('id')->all();
        });
        if (! $ids) {
            return null;
        }

        $courses = Course::publish()->with(['author', 'media'])->whereIn('id', $ids)->get()->sortBy(fn ($c) => array_search($c->id, $ids, true))->values();

        return [
            'courses' => $courses,
            'mandatory' => LearningItem::where('mandatory', true)->where('type', 'course')->whereIn('source_id', $courses->pluck('id'))->pluck('source_id')->all(),
        ];
    }
}
