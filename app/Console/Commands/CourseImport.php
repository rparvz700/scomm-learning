<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Courses\CourseImporter;
use App\Services\Courses\CourseUpdater;
use Illuminate\Console\Command;

class CourseImport extends Command
{
    protected $signature = 'course:import {file : summit-course .zip bundle or .json file} {--owner= : E-mail of the owner (default: first admin)} {--dry-run : Validate and report without saving} {--update : Update the existing course the file came from (matched by its id) instead of creating a new one} {--remove-missing : With --update: also remove lessons and questions that are not in the file}';

    protected $description = 'Import a course bundle (.zip with files) or JSON document as a new draft course';

    public function handle(CourseImporter $importer): int
    {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $owner = $this->option('owner')
            ? User::where('email', $this->option('owner'))->first()
            : User::where('user_type', User::ROLE_ADMIN)->orderBy('id')->first();

        if (! $owner) {
            $this->error('No owner found; pass --owner=<e-mail>.');

            return self::FAILURE;
        }

        $isZip = str_starts_with((string) file_get_contents($file, false, null, 0, 2), 'PK');

        if ($this->option('update')) {
            $updater = app(CourseUpdater::class);
            $report = $isZip
                ? $updater->updateBundle($file, $owner, (bool) $this->option('dry-run'), (bool) $this->option('remove-missing'), basename($file))
                : $updater->update((array) json_decode(file_get_contents($file), true), $owner, (bool) $this->option('dry-run'), (bool) $this->option('remove-missing'), basename($file));
        } else {
            $report = $isZip
            ? $importer->importBundle($file, $owner, (bool) $this->option('dry-run'), basename($file))
            : $importer->import((array) json_decode(file_get_contents($file), true), $owner, (bool) $this->option('dry-run'), basename($file));
        }

        foreach ($report['errors'] as $path => $messages) {
            foreach ($messages as $message) {
                $this->error("{$path}: {$message}");
            }
        }
        foreach ($report['warnings'] as $warning) {
            $this->warn($warning);
        }

        if (! $report['ok']) {
            return self::FAILURE;
        }

        $this->table(['Part', 'Count'], collect($report['counts'])->map(fn ($n, $k) => [$k, $n])->values()->all());
        $this->info($this->option('dry-run') ? 'Dry run only, nothing saved.' : ($this->option('update') ? "Updated course #{$report['course_id']}." : "Imported as draft course #{$report['course_id']}."));

        return self::SUCCESS;
    }
}
