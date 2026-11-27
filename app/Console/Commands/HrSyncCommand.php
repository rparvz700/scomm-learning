<?php

namespace App\Console\Commands;

use App\Services\HrSync;
use Illuminate\Console\Command;

class HrSyncCommand extends Command
{
    protected $signature = 'hr:sync {--dry-run : Report what would change, save nothing}';

    protected $description = 'Sync people and organisation data from the HR database (read only)';

    public function handle(HrSync $sync): int
    {
        if (! config('hr.enabled') && ! $this->option('dry-run')) {
            $this->warn('HR sync is disabled (HR_SYNC_ENABLED=false). Use --dry-run to preview.');

            return self::SUCCESS;
        }

        $report = $sync->run((bool) $this->option('dry-run'));

        if (! $report['ok']) {
            $this->error('HR sync failed: '.$report['error']);

            return self::FAILURE;
        }

        $this->table(['Item', 'Count'], collect($report['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());
        if ($report['unmatched']) {
            $this->warn('Not matched to a portal account: '.implode(', ', array_slice($report['unmatched'], 0, 10)).(count($report['unmatched']) > 10 ? ' ...' : ''));
        }
        $this->info($this->option('dry-run') ? 'Dry run only, nothing saved.' : 'HR sync finished.');

        return self::SUCCESS;
    }
}
