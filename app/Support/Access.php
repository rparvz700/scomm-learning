<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles and permissions of the portal.
 *
 * users.user_type (admin / instructor / student) stays the base role that today's screens use; Spatie roles sit beside it and
 * add the finer ones (manager, L&D admin). The base role is kept in sync automatically, other roles are never touched by it.
 */
class Access
{
    public const LEARNER = 'learner';

    public const INSTRUCTOR = 'instructor';

    public const MANAGER = 'manager';

    public const LND_ADMIN = 'lnd_admin';

    public const ADMIN = 'admin';

    /** @var array<string, list<string>> role => permissions ("admin" gets everything through Gate::before). */
    public const ROLES = [
        self::LEARNER => [],
        self::INSTRUCTOR => ['courses.create'],
        self::MANAGER => ['reports.view'],
        self::LND_ADMIN => ['courses.create', 'courses.approve', 'assignments.manage', 'reports.view', 'organisation.manage', 'sessions.manage', 'content.manage', 'enrollments.approve'],
        self::ADMIN => [],
    ];

    public const PERMISSIONS = [
        'courses.create', 'courses.approve', 'assignments.manage', 'reports.view', 'organisation.manage', 'users.manage', 'audit.view', 'sessions.manage', 'content.manage', 'enrollments.approve',
    ];

    private const BASE = [
        User::ROLE_ADMIN => self::ADMIN,
        User::ROLE_INSTRUCTOR => self::INSTRUCTOR,
        User::ROLE_STUDENT => self::LEARNER,
    ];

    /**
     * The four roles an administrator can give, in the order shown. Everybody is a learner already.
     * "administrator" and "instructor" are stored in users.user_type (one of the two at most, an administrator can teach too);
     * "manager" and "lnd_admin" are Spatie roles on top of it.
     */
    public const ASSIGNABLE = ['administrator', 'instructor', 'lnd_admin', 'manager'];

    /** The assignable roles this person holds (an administrator also counts as instructor). @return list<string> */
    public static function held(User $user): array
    {
        return array_values(array_filter([
            $user->isAdmin() ? 'administrator' : null,
            $user->isInstructor() ? 'instructor' : null,   // an administrator can teach too
            $user->hasRole(self::LND_ADMIN) ? 'lnd_admin' : null,
            $user->hasRole(self::MANAGER) ? 'manager' : null,
        ]));
    }

    /** Set exactly these assignable roles. @param list<string> $roles */
    public static function assign(User $user, array $roles): void
    {
        $roles = array_intersect(self::ASSIGNABLE, $roles);

        // administrator wins over instructor: it already includes teaching
        $user->user_type = in_array('administrator', $roles, true) ? User::ROLE_ADMIN : (in_array('instructor', $roles, true) ? User::ROLE_INSTRUCTOR : User::ROLE_STUDENT);
        $user->save();

        foreach ([self::LND_ADMIN => 'lnd_admin', self::MANAGER => 'manager'] as $role => $key) {
            in_array($key, $roles, true) ? $user->assignRole($role) : $user->removeRole($role);
        }
    }

    /** Permissions an administrator can tick per role (the others in PERMISSIONS are reserved and not enforced anywhere yet). */
    public const MANAGED = ['courses.create', 'courses.approve', 'enrollments.approve', 'assignments.manage', 'sessions.manage', 'content.manage', 'reports.view'];

    /** Roles whose permissions can be edited; learner has none and administrator holds everything. */
    public const EDITABLE = [self::INSTRUCTOR, self::MANAGER, self::LND_ADMIN];

    /**
     * Creates what is missing and never overwrites what an administrator changed: a new role gets its default permissions,
     * a new permission goes to the roles that have it by default.
     */
    public static function seed(): void
    {
        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::findOrCreate($name, 'web');
            if ($permission->wasRecentlyCreated) {
                foreach (self::ROLES as $role => $defaults) {
                    in_array($name, $defaults, true) && Role::findOrCreate($role, 'web')->givePermissionTo($name);
                }
            }
        }
        foreach (self::ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->wasRecentlyCreated && $role->syncPermissions($permissions);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Put a role back to the permissions it ships with. */
    public static function resetRole(string $name): void
    {
        Role::findByName($name, 'web')->syncPermissions(self::ROLES[$name] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Give every existing user the base role that matches users.user_type (idempotent). */
    public static function backfill(): void
    {
        DB::table('users')->orderBy('id')->select('id', 'user_type')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                $user = User::find($row->id);
                $user && self::syncBaseRole($user);
            }
        });
    }

    public static function syncBaseRole(User $user): void
    {
        $base = self::BASE[$user->user_type] ?? self::LEARNER;

        foreach (self::BASE as $role) {
            if ($role !== $base && $user->hasRole($role)) {
                $user->removeRole($role);
            }
        }

        if (! $user->hasRole($base)) {
            Role::findOrCreate($base, 'web');
            $user->assignRole($base);
        }
    }
}
