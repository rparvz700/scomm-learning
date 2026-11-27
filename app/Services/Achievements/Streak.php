<?php

namespace App\Services\Achievements;

use Illuminate\Support\Carbon;

/**
 * Learning streak in weeks. A week counts when there was any learning activity in it (Monday to Sunday). One missed week is forgiven
 * per calendar quarter. The current week is never held against you: it is still in progress.
 */
class Streak
{
    /**
     * @param  list<string>  $activeWeeks  Monday dates (Y-m-d) of the weeks with activity
     * @return array{current: int, longest: int, runs: list<list<string>>} runs = the active weeks of each streak, oldest first
     */
    public static function compute(array $activeWeeks, ?Carbon $now = null): array
    {
        $now ??= now();
        $thisWeek = $now->copy()->startOfWeek();
        $weeks = collect($activeWeeks)->unique()->sort()->values();
        if ($weeks->isEmpty()) {
            return ['current' => 0, 'longest' => 0, 'runs' => []];
        }

        $runs = [];
        $run = [];
        $usedQuarter = [];
        $previous = null;
        foreach ($weeks as $week) {
            $date = Carbon::parse($week)->startOfWeek();
            if ($previous) {
                $missing = (int) $previous->diffInWeeks($date) - 1;
                $forgiven = $missing === 1 && ! isset($usedQuarter[self::quarter($previous->copy()->addWeek())]);
                if ($missing === 0 || $forgiven) {
                    $missing === 1 && ($usedQuarter[self::quarter($previous->copy()->addWeek())] = true);
                } else {
                    $runs[] = $run;
                    $run = [];
                    $usedQuarter = [];
                }
            }
            $run[] = $date->toDateString();
            $previous = $date;
        }
        $runs[] = $run;

        $last = end($runs);
        $lastWeek = Carbon::parse(end($last))->startOfWeek();
        $gap = (int) $lastWeek->diffInWeeks($thisWeek) - 1;   // full weeks since the last active one, not counting this week
        $alive = $gap <= 0 || ($gap === 1 && ! isset($usedQuarter[self::quarter($lastWeek->copy()->addWeek())]));

        return ['current' => $alive ? count($last) : 0, 'longest' => max(array_map('count', $runs)), 'runs' => $runs];
    }

    private static function quarter(Carbon $week): string
    {
        return $week->format('Y').'-Q'.$week->quarter;
    }
}
