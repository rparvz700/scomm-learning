<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\User;
use App\Services\Achievements\Catalogue;
use App\Services\Home\HomeScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The top few people by points, this month and all time. Only people who joined are listed; staff are never ranked. */
class LeaderboardWidget implements HomeWidget
{
    public function key(): string
    {
        return 'leaderboard';
    }

    public function data(User $user): ?array
    {
        $scope = HomeScope::key($user);
        $boards = Cache::remember('home-board:'.$scope, (int) config('home.cache_seconds', 300), fn () => [
            'month' => $this->board($user, now()->startOfMonth()),
            'all' => $this->board($user, null),
        ]);

        $joined = (bool) $user->show_on_leaderboard && $user->show_achievements !== false;

        return [
            'month' => $this->mark($boards['month'], $user), 'all' => $this->mark($boards['all'], $user),
            'joined' => $joined, 'eligible' => $this->eligible($user),
            'me' => $joined ? ['month' => $this->rank($user, now()->startOfMonth()), 'all' => $this->rank($user, null)] : null,
        ];
    }

    /** Joined, achievements on, active, in scope, and not staff (admins and L&D run the programme, they do not compete). */
    private function eligibleQuery(User $viewer)
    {
        return HomeScope::people($viewer)->where('show_on_leaderboard', true)->where('show_achievements', true)->where('user_type', '!=', User::ROLE_ADMIN)
            ->whereNotIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('model_type', User::class)->whereIn('roles.name', ['lnd_admin', 'admin'])->select('model_id'));
    }

    private function eligible(User $user): bool
    {
        return $user->user_type !== User::ROLE_ADMIN && ! $user->hasAnyRole(['lnd_admin', 'admin']);
    }

    /** @return list<array{id: int, name: string, level: string, points: int}> */
    private function board(User $viewer, ?Carbon $from): array
    {
        $points = DB::table('learning_points')->whereIn('user_id', $this->eligibleQuery($viewer)->select('id'))
            ->when($from, fn ($q) => $q->where('awarded_at', '>=', $from))->selectRaw('user_id, sum(points) as p')->groupBy('user_id')
            ->orderByDesc('p')->limit((int) config('home.leaderboard_size', 5))->pluck('p', 'user_id');
        $users = User::whereIn('id', $points->keys())->get(['id', 'name'])->keyBy('id');
        $totals = DB::table('learning_points')->whereIn('user_id', $points->keys())->selectRaw('user_id, sum(points) as p')->groupBy('user_id')->pluck('p', 'user_id');

        $rows = [];
        foreach ($points as $id => $p) {
            $rows[] = ['id' => (int) $id, 'name' => self::shortName((string) ($users[$id]->name ?? '')), 'level' => Catalogue::level((int) ($totals[$id] ?? $p))['key'], 'points' => (int) $p];
        }

        return $rows;
    }

    /** @param list<array{id: int, name: string, level: string, points: int}> $rows @return list<array{rank: int, id: int, name: string, level: string, points: int, me: bool}> */
    private function mark(array $rows, User $viewer): array
    {
        return array_map(fn ($row, $i) => $row + ['rank' => $i + 1, 'me' => $row['id'] === $viewer->id], $rows, array_keys($rows));
    }

    /** My place among the people who joined, or null when I have no points in the period. */
    private function rank(User $user, ?Carbon $from): ?array
    {
        $mine = (int) DB::table('learning_points')->where('user_id', $user->id)->when($from, fn ($q) => $q->where('awarded_at', '>=', $from))->sum('points');
        if ($mine <= 0) {
            return null;
        }
        $ahead = DB::query()->fromSub(
            DB::table('learning_points')->whereIn('user_id', $this->eligibleQuery($user)->where('id', '!=', $user->id)->select('id'))
                ->when($from, fn ($q) => $q->where('awarded_at', '>=', $from))->selectRaw('user_id, sum(points) as p')->groupBy('user_id')->havingRaw('sum(points) > ?', [$mine]),
            'ahead'
        )->count();

        return ['rank' => $ahead + 1, 'points' => $mine];
    }

    /** "Rima K.": first name and the initial of the last one. */
    public static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }

        return $parts[0].' '.Str::upper(mb_substr((string) end($parts), 0, 1)).'.';
    }
}
