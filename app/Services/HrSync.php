<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * One-way sync from the HR database: organisation tables, people's company / department / designation / manager / joining date,
 * and leavers (blocked). Matching order: external_ref (HR employee id), emp_id, e-mail. A dry run does everything inside a transaction
 * and rolls it back, so the report is exactly what a real run would do.
 */
class HrSync
{
    /** @return array{ok: bool, error: string|null, counts: array<string, int>, unmatched: list<string>} */
    public function run(bool $dryRun = false): array
    {
        $counts = ['rows' => 0, 'updated' => 0, 'created' => 0, 'blocked' => 0, 'unchanged' => 0, 'companies' => 0, 'departments' => 0, 'designations' => 0, 'managers' => 0, 'skipped' => 0];
        $unmatched = [];

        try {
            $rows = $this->rows();
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'counts' => $counts, 'unmatched' => []];
        }

        DB::beginTransaction();

        try {
            $byEmployee = [];
            foreach ($rows as $row) {
                $counts['rows']++;
                $id = $this->value($row, 'employee_id');
                $email = Str::lower($this->value($row, 'email'));

                if ($id === '' && $email === '') {
                    $counts['skipped']++;

                    continue;
                }

                $user = $this->match($id, $email);
                $leaver = in_array(Str::lower($this->value($row, 'status')), array_map('strtolower', config('hr.leaver_values')), true);

                if (! $user) {
                    if (! config('hr.create_missing') || $leaver || $email === '') {
                        $unmatched[] = $email ?: $id;
                        $counts['skipped']++;

                        continue;
                    }
                    $user = new User(['name' => $this->value($row, 'name') ?: Str::before($email, '@'), 'email' => $email]);
                    $user->password = Str::random(40);
                    $user->user_type = User::ROLE_STUDENT;
                    $user->active_status = User::STATUS_ACTIVE;
                    $user->first_login_success = false;
                    $counts['created']++;
                }

                $before = $user->exists ? $user->only(['emp_id', 'company_name', 'department_id', 'designation_id', 'joined_at', 'external_ref', 'active_status']) : [];

                $companySlug = $this->company($row, $counts);
                $user->forceFill(array_filter([
                    'external_ref' => $id ?: null,
                    'emp_id' => $id ?: $user->emp_id,
                    'company_name' => $companySlug,
                    'department_id' => $this->department($row, $companySlug, $counts),
                    'designation_id' => $this->designation($row, $counts),
                    'joined_at' => $this->date($this->value($row, 'joined_at')),
                ], fn ($v) => $v !== null));

                if ($leaver && ! $user->isAdmin() && $user->id !== 1 && $user->active_status !== User::STATUS_BLOCKED) {
                    $user->active_status = User::STATUS_BLOCKED;
                    $counts['blocked']++;
                }

                $changed = ! $user->exists || $user->isDirty();
                $user->save();
                $changed && $before !== [] ? $counts['updated']++ : ($before !== [] ? $counts['unchanged']++ : null);

                if ($id !== '') {
                    $byEmployee[$id] = $user->id;
                }
            }

            // managers need everyone loaded first
            foreach ($rows as $row) {
                $manager = $this->value($row, 'manager_employee_id');
                $id = $this->value($row, 'employee_id');
                if ($manager === '' || $id === '' || ! isset($byEmployee[$id])) {
                    continue;
                }
                $managerId = $byEmployee[$manager] ?? User::where('external_ref', $manager)->orWhere('emp_id', $manager)->value('id');
                if ($managerId && $managerId !== $byEmployee[$id]) {
                    $counts['managers'] += User::whereKey($byEmployee[$id])->where(fn ($q) => $q->whereNull('manager_id')->orWhere('manager_id', '!=', $managerId))->update(['manager_id' => $managerId]);
                }
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return ['ok' => false, 'error' => $e->getMessage(), 'counts' => $counts, 'unmatched' => $unmatched];
        }

        return ['ok' => true, 'error' => null, 'counts' => $counts, 'unmatched' => array_slice(array_unique($unmatched), 0, 50)];
    }

    /** @return Collection<int, stdClass> */
    private function rows()
    {
        return DB::connection(config('hr.connection'))->table(config('hr.table'))->get();
    }

    private function value(object $row, string $key): string
    {
        $column = config("hr.columns.{$key}");

        return trim((string) ($row->{$column} ?? ''));
    }

    private function match(string $id, string $email): ?User
    {
        return ($id !== '' ? User::where('external_ref', $id)->first() ?? User::where('emp_id', $id)->first() : null)
            ?? ($email !== '' ? User::where('email', $email)->first() : null);
    }

    /** @param  array<string, int>  $counts */
    private function company(object $row, array &$counts): ?string
    {
        $text = $this->value($row, 'company');
        if ($text === '') {
            return null;
        }
        $slug = Str::lower((string) (config('hr.company_map')[$text] ?? Str::slug($text, '-')));
        if (! Company::where('slug', $slug)->exists()) {
            Company::create(['slug' => $slug, 'name' => $text, 'external_ref' => $text]);
            $counts['companies']++;
        }

        return $slug;
    }

    /** @param  array<string, int>  $counts */
    private function department(object $row, ?string $companySlug, array &$counts): ?int
    {
        $name = $this->value($row, 'department');
        if ($name === '') {
            return null;
        }
        $companyId = $companySlug ? Company::where('slug', $companySlug)->value('id') : null;
        $department = Department::where('name', $name)->where('company_id', $companyId)->first();
        if (! $department) {
            $department = Department::create(['name' => $name, 'company_id' => $companyId, 'external_ref' => $name]);
            $counts['departments']++;
        }

        return $department->id;
    }

    /** @param  array<string, int>  $counts */
    private function designation(object $row, array &$counts): ?int
    {
        $name = $this->value($row, 'designation');
        if ($name === '') {
            return null;
        }
        $designation = Designation::firstOrCreate(['name' => $name], ['external_ref' => $name]);
        $designation->wasRecentlyCreated && $counts['designations']++;

        return $designation->id;
    }

    private function date(string $value): ?string
    {
        try {
            return $value === '' ? null : Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
