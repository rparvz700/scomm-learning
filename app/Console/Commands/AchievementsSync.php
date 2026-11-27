<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Achievements\AchievementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Works out points and badges from what people already did. Run it once to backfill history (it keeps the original dates and sends no notices
 * for a person's first run); it is also scheduled nightly to pick up streaks and anything the live hooks missed.
 */
class AchievementsSync extends Command
{
    protected $signature = 'achievements:sync {--user= : Only this user id} {--dry-run : Report what would be awarded, save nothing}';

    protected $description = 'Award points and badges from existing learning history (safe to repeat)';

    public function handle(AchievementService $service): int
    {
        $dry = (bool) $this->option('dry-run');
        $query = User::query()->where('active_status', User::STATUS_ACTIVE)->when($this->option('user'), fn ($q, $id) => $q->whereKey($id));
        $people = $points = $badges = 0;

        $run = function () use ($query, $service, &$people, &$points, &$badges) {
            $query->orderBy('id')->each(function (User $user) use ($service, &$people, &$points, &$badges) {
                $before = $service->total($user->id);
                $result = $service->sync($user);
                $people++;
                $points += $result['points'] - $before;
                $badges += count($result['new_badges']);
            });
        };

        if ($dry) {
            DB::beginTransaction();
            try {
                $run();
            } finally {
                DB::rollBack();
            }
        } else {
            $run();
        }

        $this->line(($dry ? 'DRY RUN: nothing was saved. ' : '')."People checked: {$people}, points awarded: {$points}, badges awarded: {$badges}");

        return self::SUCCESS;
    }
}
