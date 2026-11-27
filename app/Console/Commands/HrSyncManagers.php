<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Fills users.manager_id from the HR web service (each employee's supervisor e-mail). Read only on the HR side; previews unless --apply.
 */
class HrSyncManagers extends Command
{
    protected $signature = 'hr:sync-managers {--apply : Save the manager links (without it nothing is changed)}';

    protected $description = 'Set each person\'s manager from the HR web service (supervisor e-mail)';

    public function handle(): int
    {
        $url = rtrim((string) config('hr.api.url'), '/');
        $token = (string) config('hr.api.token');
        if ($url === '' || $token === '') {
            $this->error('Set HR_API_URL and HR_API_TOKEN in .env first.');

            return self::FAILURE;
        }

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(30)->get($url.'/employees', array_filter(['company' => config('hr.api.company')]));
        } catch (\Throwable $e) {
            $this->error('Could not reach the HR service: '.$e->getMessage());

            return self::FAILURE;
        }
        if (! $response->successful()) {
            $this->error('The HR service answered '.$response->status().'.');

            return self::FAILURE;
        }

        // email => supervisor email, from the HR list
        $pairs = collect($response->json('data', []))
            ->map(fn ($row) => [mb_strtolower(trim((string) data_get($row, 'employee.email'))), mb_strtolower(trim((string) data_get($row, 'employee.supervisor_email')))])
            ->filter(fn ($p) => $p[0] !== '')
            ->unique(fn ($p) => $p[0]);

        $ids = User::pluck('id', 'email')->mapWithKeys(fn ($id, $email) => [mb_strtolower((string) $email) => $id]);
        $current = User::pluck('manager_id', 'id');

        $changes = [];
        $counts = ['in_hr' => $pairs->count(), 'no_account' => 0, 'no_supervisor' => 0, 'supervisor_no_account' => 0, 'unchanged' => 0, 'to_set' => 0];
        $unmatched = [];
        foreach ($pairs as [$email, $supervisor]) {
            $id = $ids->get($email);
            if ($id === null) {
                $counts['no_account']++;
                $unmatched[] = $email;

                continue;
            }
            if ($supervisor === '' || $supervisor === $email) {
                $counts['no_supervisor']++;

                continue;
            }
            $managerId = $ids->get($supervisor);
            if ($managerId === null) {
                $counts['supervisor_no_account']++;

                continue;
            }
            if ((int) $current->get($id) === (int) $managerId) {
                $counts['unchanged']++;

                continue;
            }
            $changes[$id] = $managerId;
            $counts['to_set']++;
        }

        $this->table(['Item', 'Count'], collect($counts)->map(fn ($n, $k) => [$k, $n])->values()->all());
        if ($unmatched) {
            $this->warn('In HR but no portal account: '.implode(', ', array_slice($unmatched, 0, 10)).(count($unmatched) > 10 ? ' ...' : ''));
        }

        if (! $this->option('apply')) {
            $this->info('Preview only, nothing saved. Run again with --apply to save.');

            return self::SUCCESS;
        }
        foreach ($changes as $userId => $managerId) {
            User::whereKey($userId)->update(['manager_id' => $managerId]);
        }
        $this->info(count($changes).' manager links saved.');

        return self::SUCCESS;
    }
}
