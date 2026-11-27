<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Roles and what each may do: members, and the permissions of the roles that can be edited. */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions:id,name')->withCount('users')->get()->keyBy('name');

        // the base roles follow users.user_type, so count the people the same way People does
        $members = [
            Access::LEARNER => User::where('user_type', User::ROLE_STUDENT)->doesntHave('roles', 'and', fn ($r) => $r->whereIn('name', [Access::LND_ADMIN, Access::MANAGER]))->count(),
            Access::INSTRUCTOR => User::where('user_type', User::ROLE_INSTRUCTOR)->count(),
            Access::MANAGER => $roles[Access::MANAGER]->users_count ?? 0,
            Access::LND_ADMIN => $roles[Access::LND_ADMIN]->users_count ?? 0,
            Access::ADMIN => User::where('user_type', User::ROLE_ADMIN)->count(),
        ];

        return view('themes.summit.admin.roles', [
            'order' => [Access::LEARNER, Access::INSTRUCTOR, Access::MANAGER, Access::LND_ADMIN, Access::ADMIN],
            'granted' => $roles->map(fn (Role $r) => $r->permissions->pluck('name')->all()),
            'members' => $members,
        ]);
    }

    public function update(Request $request, string $role): RedirectResponse
    {
        abort_unless(in_array($role, Access::EDITABLE, true), 404);

        $data = $request->validate(['permissions' => ['nullable', 'array'], 'permissions.*' => [Rule::in(Access::MANAGED)]]);

        $model = Role::findByName($role, 'web');
        // permissions outside the list shown here (reserved ones) are left as they are
        $kept = $model->permissions->pluck('name')->reject(fn ($p) => in_array($p, Access::MANAGED, true))->all();
        $model->syncPermissions(array_merge($kept, (array) ($data['permissions'] ?? [])));

        return back()->with('success', __('ui.org.saved'));
    }

    public function reset(string $role): RedirectResponse
    {
        abort_unless(in_array($role, Access::EDITABLE, true), 404);
        Access::resetRole($role);

        return back()->with('success', __('ui.org.saved'));
    }
}
