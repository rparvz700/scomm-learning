<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** User administration (admin only). */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $ids = array_filter((array) $request->bulk_ids);

        if ($request->isMethod('post') && $request->bulk_action_btn && $ids) {
            // Never let an admin lock themselves out or remove the first (root) admin.
            $ids = array_values(array_diff($ids, [1, Auth::id()]));

            if ($request->bulk_action_btn === 'update_status') {
                $request->validate(['status' => ['required', 'integer', Rule::in([0, 1, 2])]]);
                User::whereIn('id', $ids)->update(['active_status' => $request->status]);

                return back()->with('success', __a('bulk_action_success'));
            }

            if ($request->bulk_action_btn === 'delete') {
                $blocked = [];
                foreach (User::whereIn('id', $ids)->get() as $user) {
                    if ($user->authoredCoursesCount() > 0) {
                        $blocked[] = $user->name;

                        continue;
                    }
                    $user->deleteWithDependencies();
                }

                return back()->with($blocked ? 'error' : 'success', $blocked
                    ? __a('users_with_courses_not_deleted').' '.implode(', ', $blocked)
                    : __a('bulk_action_success'));
            }
        }

        $users = User::query()
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('emp_id', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($request->filter_user_group, fn ($q, $role) => $q->where('user_type', $role))
            ->when($request->filled('filter_status'), fn ($q) => $q->where('active_status', $request->filter_status))
            ->orderByDesc('id')
            ->paginate(100)
            ->withQueryString();

        if (config('lms.theme') === 'summit') {
            return redirect()->route('people');
        }

        return view('admin.users.index', ['title' => __a('users'), 'users' => $users]);
    }

    public function create()
    {
        return admin_view('users.create', ['title' => __a('add_user'), 'companies' => config('lms.companies')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'emp_id' => ['nullable', 'string', 'max:100'],
            'user_type' => ['required', Rule::in(User::ROLES)],
            'company_name' => ['nullable', Rule::in(array_keys(config('lms.companies')))],
            'password' => ['required', Password::min(8)],
        ]);

        $user = new User(collect($data)->only(['name', 'email', 'emp_id', 'company_name'])->all());
        $user->password = $data['password'];
        $user->user_type = $data['user_type'];
        $user->active_status = User::STATUS_ACTIVE;
        $user->first_login_success = false; // must pick their own password on first sign in
        $user->save();

        return redirect(route('users'))->with('success', __a('user_created'));
    }

    public function blockUnblock(Request $request): RedirectResponse
    {
        $request->validate(['user_id' => ['required', 'integer']]);

        $user = User::findOrFail($request->user_id);
        abort_if($user->id === Auth::id() || $user->id === 1, 403);

        $user->forceFill(['active_status' => $user->active_status === User::STATUS_BLOCKED ? User::STATUS_ACTIVE : User::STATUS_BLOCKED])->save();

        return back()->with('success', __a('success'));
    }

    public function changePassword()
    {
        return admin_view('change_password', ['title' => __a('change_password')]);
    }

    public function changePasswordPost(Request $request): RedirectResponse
    {
        $request->validate([
            'old_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = Auth::user();
        $user->password = $request->new_password;
        $user->save();
        Auth::logoutOtherDevices($request->new_password);

        return back()->with('success', __a('password_changed_msg'));
    }
}
