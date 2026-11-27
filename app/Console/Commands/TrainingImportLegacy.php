<?php

namespace App\Console\Commands;

use App\Services\Training\LegacyImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Imports the former training-survey application's data from a database that holds its dump. */
class TrainingImportLegacy extends Command
{
    protected $signature = 'training:import-legacy
        {source? : Name of the database that holds the old application\'s data (same server as the portal)}
        {--connection= : Use an already configured database connection instead of a database name}
        {--dry-run : Do everything, report what would happen, then roll it all back}';

    protected $description = 'Import sessions, attendance and survey data of the training-survey application (use --dry-run first)';

    public function handle(): int
    {
        $name = $this->option('connection');
        if (! $name) {
            $source = $this->argument('source');
            if (! $source) {
                $this->error('Give the database name that holds the old data, or --connection=<name>.');

                return self::INVALID;
            }
            $name = 'training_legacy';
            config(['database.connections.'.$name => array_merge(config('database.connections.'.config('database.default')), ['database' => $source])]);
        }

        $dry = (bool) $this->option('dry-run');
        $report = (new LegacyImporter(DB::connection($name)))->run($dry);

        $this->line($dry ? 'DRY RUN: nothing was saved.' : 'Import finished.');
        $this->table(['What', 'Count'], collect($report['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());
        foreach ($report['issues'] as $title => $items) {
            $this->warn(count($items).' '.$title.(count($items) > 8 ? ' (first 8 shown)' : ''));
            foreach (array_slice($items, 0, 8) as $item) {
                $this->line('   - '.$item);
            }
        }

        return self::SUCCESS;
    }
}
