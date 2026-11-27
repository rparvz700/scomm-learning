<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Companies, departments, designations and who sits where (admin only; HR sync fills the same tables later). */
class OrganisationController extends Controller
{
    public function index()
    {
        return view('themes.summit.admin.organisation', [
            'companies' => Company::withCount('users')->orderBy('name')->get(),
            'departments' => Department::with('company')->withCount('users')->orderBy('name')->get(),
            'designations' => Designation::withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash:ascii', 'max:50', 'unique:companies,slug'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $data['slug'] = mb_strtolower($data['slug']);

        Company::create($data);

        return back()->with('success', __('ui.org.saved'));
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('departments')->where('company_id', $request->input('company_id'))],
        ]);

        Department::create($data);

        return back()->with('success', __('ui.org.saved'));
    }

    public function storeDesignation(Request $request): RedirectResponse
    {
        Designation::create($request->validate(['name' => ['required', 'string', 'max:255', 'unique:designations,name']]));

        return back()->with('success', __('ui.org.saved'));
    }

    public function destroyDepartment(Department $department): RedirectResponse
    {
        User::where('department_id', $department->id)->update(['department_id' => null]);
        $department->delete();

        return back()->with('success', __('ui.org.deleted'));
    }

    public function destroyDesignation(Designation $designation): RedirectResponse
    {
        User::where('designation_id', $designation->id)->update(['designation_id' => null]);
        $designation->delete();

        return back()->with('success', __('ui.org.deleted'));
    }

    /** Place one person (found by e-mail) in the organisation. */
    public function assign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'company_name' => ['nullable', 'exists:companies,slug'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'manager_email' => ['nullable', 'email', 'exists:users,email'],
            'joined_at' => ['nullable', 'date'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $manager = ! empty($data['manager_email']) ? User::where('email', $data['manager_email'])->firstOrFail() : null;

        if ($manager?->id === $user->id) {
            return back()->withErrors(['manager_email' => __('ui.org.own_manager')])->withInput();
        }

        $user->forceFill([
            'company_name' => $data['company_name'] ?? $user->company_name,
            'department_id' => $data['department_id'] ?? null,
            'designation_id' => $data['designation_id'] ?? null,
            'manager_id' => $manager?->id,
            'joined_at' => $data['joined_at'] ?? null,
        ])->save();

        return back()->with('success', __('ui.org.saved'));
    }
}
