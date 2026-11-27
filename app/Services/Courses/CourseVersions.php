<?php

namespace App\Services\Courses;

use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\User;

/** Version history: a snapshot is the exported document, so restoring is "import this snapshot as a new draft". */
class CourseVersions
{
    public function __construct(private readonly CourseExporter $exporter) {}

    public function snapshot(Course $course, ?User $by = null, ?string $note = null): CourseVersion
    {
        return CourseVersion::create([
            'course_id' => $course->id,
            'user_id' => $by?->id,
            'note' => $note,
            'snapshot' => json_encode($this->exporter->export($course), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
