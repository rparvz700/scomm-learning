<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\Review;
use App\Models\Training\TrainingAttendance;
use App\Models\User;
use App\Services\Home\HomeScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Four big numbers about how learning is going (this month, in the person's company). Hidden when too few people are behind them. */
class PulseWidget implements HomeWidget
{
    public function key(): string
    {
        return 'pulse';
    }

    public function data(User $user): ?array
    {
        $people = HomeScope::people($user)->count();
        if ($people < (int) config('home.min_group', 5)) {
            return null;
        }

        return Cache::remember('home-pulse:'.HomeScope::key($user), (int) config('home.cache_seconds', 300), fn () => [
            'scope' => HomeScope::key($user),
            'people' => $people,
            'tiles' => $this->tiles($user, $people),
        ]);
    }

    /** @return list<array{key: string, value: float|int, delta: array{pct: int, dir: string}|null, extra: int|null}> */
    private function tiles(User $user, int $people): array
    {
        $ids = HomeScope::people($user)->select('id');
        $start = now()->startOfMonth();
        $lastStart = $start->copy()->subMonth();

        $courseItems = LearningItem::where('type', 'course')->select('id');
        $completed = fn (Carbon $from, Carbon $to) => LearningRecord::where('status', LearningRecord::COMPLETED)->whereBetween('completed_at', [$from, $to])
            ->whereIn('user_id', $ids)->whereIn('learning_item_id', $courseItems)->count();
        $attended = fn (Carbon $from, Carbon $to) => TrainingAttendance::whereBetween(DB::raw('coalesce(marked_at, created_at)'), [$from, $to])->whereIn('user_id', $ids)->count();

        // anybody with any learning activity in the last 30 days
        $since = now()->subDays(30);
        $active = collect()
            ->merge(DB::table('lecture_progress')->where('updated_at', '>=', $since)->whereIn('user_id', $ids)->pluck('user_id'))
            ->merge(LearningRecord::where('updated_at', '>=', $since)->whereIn('user_id', $ids)->pluck('user_id'))
            ->merge(TrainingAttendance::where('created_at', '>=', $since)->whereIn('user_id', $ids)->pluck('user_id'))
            ->unique()->count();

        $ratings = Review::where('review_id', 0)->where('status', 1)->where('rating', '>', 0)->where('created_at', '>=', now()->subYear())->whereIn('user_id', $ids);
        $ratingCount = (clone $ratings)->count();

        return [
            ['key' => 'completed', 'value' => $completed($start, now()), 'delta' => self::delta($completed($start, now()), $completed($lastStart, $start->copy()->subSecond())), 'extra' => null],
            ['key' => 'active', 'value' => (int) round($active * 100 / max(1, $people)), 'delta' => null, 'extra' => $active],
            ['key' => 'sessions', 'value' => $attended($start, now()), 'delta' => self::delta($attended($start, now()), $attended($lastStart, $start->copy()->subSecond())), 'extra' => null],
            ['key' => 'rating', 'value' => $ratingCount ? round((float) (clone $ratings)->avg('rating'), 1) : 0, 'delta' => null, 'extra' => $ratingCount],
        ];
    }

    /** @return array{pct: int, dir: string}|null */
    private static function delta(int $now, int $before): ?array
    {
        if ($before <= 0) {
            return null;
        }
        $pct = (int) round(($now - $before) * 100 / $before);

        return ['pct' => abs($pct), 'dir' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
    }
}
