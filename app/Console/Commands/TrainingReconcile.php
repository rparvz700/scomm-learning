<?php

namespace App\Console\Commands;

use App\Services\Training\LegacyReconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** After an import: does the portal hold everything the old application held? Exit code 1 when something that must be complete is not. */
class TrainingReconcile extends Command
{
    protected $signature = 'training:reconcile
        {source? : Name of the database that holds the old application\'s data}
        {--connection= : Use an already configured database connection instead}';

    protected $description = 'Compare the old training-survey data with the imported Training module data';

    public function handle(): int
    {
        $name = $this->option('connection');
        if (! $name) {
            if (! $this->argument('source')) {
                $this->error('Give the database name that holds the old data, or --connection=<name>.');

                return self::INVALID;
            }
            $name = 'training_legacy';
            config(['database.connections.'.$name => array_merge(config('database.connections.'.config('database.default')), ['database' => $this->argument('source')])]);
        }

        $report = (new LegacyReconciler(DB::connection($name)))->run();
        $this->table(['Old table', 'Old rows', 'In portal', 'Not in portal', ''], collect($report['rows'])->map(fn ($r) => [$r['table'], $r['legacy'], $r['portal'], $r['missing'], $r['ok'] ? 'ok' : 'MISSING'])->all());
        $this->line('Survey indexes that differ from the recomputed value: '.$report['index_mismatches']);
        $report['ok'] ? $this->info('Reconciled: everything that must be complete is complete.') : $this->error('Not reconciled. See the rows marked MISSING and the index differences above.');

        return $report['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
