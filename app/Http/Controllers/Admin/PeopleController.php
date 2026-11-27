<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** People list for admins: search and filter by organisation, role and status; CSV export. */
class PeopleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['role' => ['nullable', 'in:administrator,instructor,lnd_admin,manager,learner'], 'status' => ['nullable', 'in:0,1,2'], 'sort' => ['nullable', 'in:name,company,newest']]);

        $query = $this->filtered($request);

        if ($request->get('format') === 'csv') {
            return $this->csv($query);
        }

        $people = $query->with('roles')->paginate(50)->withQueryString();
        $departments = Department::pluck('name', 'id');
        $designations = Designation::pluck('name', 'id');
        $managers = User::whereIn('id', $people->pluck('manager_id')->filter())->pluck('name', 'id');

        return view('themes.summit.admin.people', [
            'people' => $people,
            'departments' => $departments,
            'designations' => $designations,
            'managers' => $managers,
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    /** One person: organisation details and every role, in one place. */
    public function edit(User $user)
    {
        return view('themes.summit.admin.person', [
            'person' => $user->load('manager:id,name,email'),
            'held' => Access::held($user),
            'companies' => Company::orderBy('name')->get(['slug', 'name']),
            'departments' => Department::with('company')->orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'locked' => $this->locked($user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'emp_id' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'exists:companies,slug'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'manager_email' => ['nullable', 'email', 'exists:users,email'],
            'joined_at' => ['nullable', 'date'],
            'active_status' => ['required', Rule::in([User::STATUS_PENDING, User::STATUS_ACTIVE, User::STATUS_BLOCKED])],
            'roles' => ['nullable', 'array'],
            'roles.*' => [Rule::in(Access::ASSIGNABLE)],
        ]);

        $manager = ! empty($data['manager_email']) ? User::where('email', $data['manager_email'])->firstOrFail() : null;
        if ($manager?->id === $user->id) {
            return back()->withErrors(['manager_email' => __('ui.org.own_manager')])->withInput();
        }

        // the first account and your own account keep their administrator role and stay active
        $locked = $this->locked($user);
        $roles = (array) ($data['roles'] ?? []);
        $locked && $roles[] = 'administrator';

        $user->forceFill([
            'emp_id' => $data['emp_id'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'designation_id' => $data['designation_id'] ?? null,
            'manager_id' => $manager?->id,
            'joined_at' => $data['joined_at'] ?? null,
            'active_status' => $locked ? User::STATUS_ACTIVE : $data['active_status'],
        ])->save();
        Access::assign($user, $roles);

        return redirect()->route('people.edit', $user)->with('success', __('ui.org.saved'));
    }

    /**
     * An administrator sets a new password for someone who cannot sign in: one they type, or a generated temporary one that is shown once.
     * The person must choose their own at the next sign-in unless the administrator says otherwise. Your own password is changed on your profile.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', __('ui.people.reset_self'));
        }
        $data = $request->validate([
            'mode' => ['required', Rule::in(['generate', 'set'])],
            'password' => ['required_if:mode,set', 'nullable', 'string', 'min:8', 'max:100'],
            'must_change' => ['sometimes', 'boolean'],
        ]);

        $plain = $data['mode'] === 'set' ? (string) $data['password'] : Str::password(12, symbols: false);
        $user->forceFill(['password' => $plain, 'first_login_success' => $request->boolean('must_change') ? false : true])->setRememberToken(Str::random(60));
        $user->save();
        Log::info('Password reset by an administrator.', ['admin' => auth()->id(), 'user' => $user->id]);

        // the generated password is shown once on the next page and is never stored or logged
        return redirect()->route('people.edit', $user)->with('success', __('ui.people.reset_done'))->with('temp_password', $data['mode'] === 'generate' ? $plain : null);
    }

    private function locked(User $user): bool
    {
        return $user->id === 1 || $user->id === auth()->id();
    }

    private function filtered(Request $request)
    {
        $like = fn (string $term) => '%'.addcslashes($term, '%_\\').'%';

        return User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $like($request->string('q')))
                ->orWhere('email', 'like', $like($request->string('q')))
                ->orWhere('emp_id', 'like', $like($request->string('q')))))
            ->when($request->filled('company'), fn ($q) => $q->where('company_name', $request->string('company')))
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->integer('department')))
            ->when($request->filled('role'), fn ($q) => match ((string) $request->string('role')) {
                'administrator' => $q->where('user_type', User::ROLE_ADMIN),
                'instructor' => $q->where('user_type', User::ROLE_INSTRUCTOR),
                'lnd_admin' => $q->role(Access::LND_ADMIN),
                'manager' => $q->role(Access::MANAGER),
                default => $q->where('user_type', User::ROLE_STUDENT)->doesntHave('roles', 'and', fn ($r) => $r->whereIn('name', [Access::LND_ADMIN, Access::MANAGER])),   // learner: no other role
            })
            ->when($request->filled('status'), fn ($q) => $q->where('active_status', $request->integer('status')))
            ->when($request->get('sort') === 'company', fn ($q) => $q->orderBy('company_name')->orderBy('name'))
            ->when($request->get('sort') === 'newest', fn ($q) => $q->orderByDesc('id'))
            ->when(! in_array($request->get('sort'), ['company', 'newest'], true), fn ($q) => $q->orderBy('name'));
    }

    private function csv($query): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['employee_id', 'name', 'email', 'company', 'department_id', 'designation_id', 'manager_id', 'role', 'status']);
            $query->clone()->limit(20000)->get()->each(function (User $u) use ($out) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, [$u->emp_id, $u->name, $u->email, $u->company_name, $u->getAttribute('department_id'), $u->getAttribute('designation_id'), $u->getAttribute('manager_id'), $u->user_type, $u->active_status]));
            });
            fclose($out);
        }, 'people.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
