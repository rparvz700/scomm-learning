<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Services\Courses\CourseBundle;
use App\Services\Courses\CourseExporter;
use Illuminate\Console\Command;

class CourseExport extends Command
{
    protected $signature = 'course:export {course : Course id, slug or uid} {--out= : File to write (a .zip bundle by default)} {--json : Structure only, as JSON (stdout unless --out is given)}';

    protected $description = 'Export a course as a .zip bundle (course.json + its files), or as JSON only';

    public function handle(CourseExporter $exporter, CourseBundle $bundle): int
    {
        $key = $this->argument('course');
        $course = Course::where('id', ctype_digit($key) ? $key : 0)->orWhere('slug', $key)->orWhere('uid', $key)->first();

        if (! $course) {
            $this->error("Course [{$key}] not found.");

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $json = json_encode($exporter->export($course), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($out = $this->option('out')) {
                file_put_contents($out, $json);
                $this->info("Written to {$out}");
            } else {
                $this->line($json);
            }

            return self::SUCCESS;
        }

        $out = $this->option('out') ?: $course->slug.'.summit-course.zip';
        $result = $bundle->build($course, $out);

        $this->info("Bundle written to {$out}: {$result['files']} file(s), ".number_format($result['bytes'] / 1048576, 1).' MB');
        foreach ($result['missing'] as $name) {
            $this->warn("File missing on disk, not included: {$name}");
        }

        return self::SUCCESS;
    }
}
