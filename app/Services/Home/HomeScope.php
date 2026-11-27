<?php

namespace App\Services\Home;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Whose numbers a person sees on Home: their own company; admins and L&D see the whole organisation. */
class HomeScope
{
    public static function wholeOrganisation(User $user): bool
    {
        return $user->isAdmin() || $user->can('sessions.manage') || $user->can('assignments.manage') || $user->company_name === null || $user->company_name === '';
    }

    /** Key for caches and labels: "all" or the company slug. */
    public static function key(User $user): string
    {
        return self::wholeOrganisation($user) ? 'all' : (string) $user->company_name;
    }

    /** @return Builder<User> active people in scope */
    public static function people(User $user): Builder
    {
        return User::query()->where('active_status', User::STATUS_ACTIVE)->when(! self::wholeOrganisation($user), fn ($q) => $q->where('company_name', $user->company_name));
    }
}
