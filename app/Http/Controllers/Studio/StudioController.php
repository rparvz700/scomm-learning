<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Concerns\ResolvesOwnedRecords;
use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\CourseTemplate;
use App\Models\CourseVersion;
use App\Models\LearningItem;
use App\Models\User;
use App\Services\Courses\CourseBundle;
use App\Services\Courses\CourseExporter;
use App\Services\Courses\CourseImporter;
use App\Services\Courses\CourseInsights;
use App\Services\Courses\CourseUpdater;
use App\Services\Courses\CourseVersions;
use App\Services\Courses\ReadinessChecker;
use App\Services\MediaService;
use App\Support\TableSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The instructor studio: my courses, a hub per course (readiness, versions, export, templates) and the import wizard. */
class StudioController extends Controller
{
    use ResolvesOwnedRecords;

    public function index(Request $request, ReadinessChecker $readiness)
    {
        $user = Auth::user();
        $courses = TableSearch::paginate(($user->isAdmin() ? Course::query() : $user->courses()->getQuery())->orderByDesc('updated_at'), $request, ['courses.title', 'courses.slug']);

        $stats = $courses->getCollection()->mapWithKeys(function (Course $course) use ($readiness) {
            $findings = $readiness->check($course);

            return [$course->id => [
                'errors' => collect($findings)->where('level', 'error')->count(),
                'warnings' => collect($findings)->where('level', 'warning')->count(),
            ]];
        });

        return view('themes.summit.studio.index', compact('courses', 'stats'));
    }

    public function show(int $course_id, ReadinessChecker $readiness)
    {
        $course = $this->manageableCourse($course_id);
        $findings = $readiness->check($course);

        return view('themes.summit.studio.course', [
            'course' => $course,
            'findings' => $findings,
            'ready' => $readiness->isReady($findings),
            'versions' => CourseVersion::where('course_id', $course->id)->latest('id')->limit(15)->get(['id', 'note', 'user_id', 'created_at']),
            'insights' => app(CourseInsights::class)->suggestions($course),
            'recertifyMonths' => LearningItem::where('type', 'course')->where('source_id', $course->id)->value('recertify_months'),
            'reviews' => CourseReview::where('course_id', $course->id)->latest('id')->limit(10)->get(),
            'people' => User::whereIn('id', CourseReview::where('course_id', $course->id)->pluck('user_id')->merge(CourseVersion::where('course_id', $course->id)->pluck('user_id')))->pluck('name', 'id'),
        ]);
    }

    public function quiz(int $course_id, int $quiz_id)
    {
        $course = $this->manageableCourse($course_id);
        $quiz = Content::where('course_id', $course->id)->where('item_type', 'quiz')->findOrFail($quiz_id);

        return view('themes.summit.studio.quiz', compact('course', 'quiz'));
    }

    public function outline(int $course_id)
    {
        return view('themes.summit.studio.outline', ['course' => $this->manageableCourse($course_id)]);
    }

    /** The course as one .zip (course.json + the files); ?format=json gives the structure only. */
    public function export(Request $request, int $course_id, CourseExporter $exporter, CourseBundle $bundle): StreamedResponse|BinaryFileResponse
    {
        $course = $this->manageableCourse($course_id);
        $name = Str::slug((string) $course->title) ?: 'course';

        if ($request->query('format') === 'json') {
            $json = json_encode($exporter->export($course), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return response()->streamDownload(fn () => print ($json), $name.'.summit-course.json', ['Content-Type' => 'application/json']);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'bundle');
        $bundle->build($course, $tmp);

        return response()->download($tmp, $name.'.summit-course.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    public function saveVersion(Request $request, int $course_id, CourseVersions $versions): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);
        $request->validate(['note' => ['nullable', 'string', 'max:200']]);
        $versions->snapshot($course, Auth::user(), $request->input('note') ?: 'Saved by hand');

        return back()->with('success', __('ui.studio.version_saved'));
    }

    /** Restoring never overwrites: the snapshot becomes a NEW draft course. */
    public function restoreVersion(int $version_id, CourseImporter $importer): RedirectResponse
    {
        $version = CourseVersion::findOrFail($version_id);
        $this->manageableCourse($version->course_id);

        return $this->finishImport($importer->importReusingMedia($version->document(), Auth::user(), 'version #'.$version->id));
    }

    public function duplicate(int $course_id, CourseExporter $exporter, CourseImporter $importer): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);

        return $this->finishImport($importer->importReusingMedia($exporter->export($course), Auth::user(), 'copy of #'.$course->id));
    }

    public function importForm()
    {
        return view('themes.summit.studio.import', ['report' => null, 'templates' => CourseTemplate::visibleTo(Auth::user())->orderBy('name')->get(['id', 'name', 'description', 'scope'])]);
    }

    /** Step 1: upload + dry run. Nothing is saved; the file waits in private storage until the user confirms. */
    public function importPreview(Request $request, CourseImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:zip,json,txt', 'max:'.((int) config('lms.bundle.max_mb') * 1024)]]);

        $upload = $request->file('file');
        $name = $upload->getClientOriginalName();
        $isZip = str_starts_with((string) file_get_contents($upload->getRealPath(), false, null, 0, 2), 'PK');

        if ($isZip) {
            $path = 'imports/'.Str::uuid().'.zip';
            Storage::disk('local')->putFileAs('imports', $upload, basename($path));
            $report = $importer->importBundle(Storage::disk('local')->path($path), Auth::user(), true, $name);
        } else {
            $raw = (string) file_get_contents($upload->getRealPath());
            $document = json_decode($raw, true);

            if (! is_array($document)) {
                return back()->withErrors(['file' => __('ui.studio.not_json')]);
            }

            $path = 'imports/'.Str::uuid().'.json';
            Storage::disk('local')->put($path, $raw);
            $report = $importer->import($document, Auth::user(), true, $name);
        }

        if ($report['ok']) {
            session(['studio_import' => ['path' => $path, 'name' => $name, 'zip' => $isZip]]);
        } else {
            Storage::disk('local')->delete($path);
        }

        return view('themes.summit.studio.import', ['report' => $report, 'templates' => collect()]);
    }

    /** Update an existing course from a file: step 1, a dry run that shows what would change. */
    public function updatePreview(Request $request, CourseUpdater $updater)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:zip,json,txt', 'max:'.((int) config('lms.bundle.max_mb') * 1024)], 'remove_missing' => ['nullable', 'boolean']]);

        $upload = $request->file('file');
        $name = $upload->getClientOriginalName();
        $remove = $request->boolean('remove_missing');
        $isZip = str_starts_with((string) file_get_contents($upload->getRealPath(), false, null, 0, 2), 'PK');

        if ($isZip) {
            $path = 'imports/'.Str::uuid().'.zip';
            Storage::disk('local')->putFileAs('imports', $upload, basename($path));
            $report = $updater->updateBundle(Storage::disk('local')->path($path), Auth::user(), true, $remove, $name);
        } else {
            $document = json_decode((string) file_get_contents($upload->getRealPath()), true);
            if (! is_array($document)) {
                return back()->withErrors(['file' => __('ui.studio.not_json')]);
            }
            $path = 'imports/'.Str::uuid().'.json';
            Storage::disk('local')->put($path, (string) file_get_contents($upload->getRealPath()));
            $report = $updater->update($document, Auth::user(), true, $remove, $name);
        }

        if ($report['ok']) {
            session(['studio_update' => ['path' => $path, 'name' => $name, 'zip' => $isZip, 'remove' => $remove]]);
        } else {
            Storage::disk('local')->delete($path);
        }

        return view('themes.summit.studio.import', ['report' => $report, 'mode' => 'update', 'remove' => $remove, 'templates' => collect()]);
    }

    /** Update step 2: apply what was previewed. */
    public function updateConfirm(CourseUpdater $updater): RedirectResponse
    {
        $pending = session('studio_update');
        abort_unless($pending && str_starts_with($pending['path'], 'imports/') && Storage::disk('local')->exists($pending['path']), 404);
        session()->forget('studio_update');

        try {
            if ($pending['zip']) {
                $report = $updater->updateBundle(Storage::disk('local')->path($pending['path']), Auth::user(), false, $pending['remove'], $pending['name']);
            } else {
                $report = $updater->update((array) json_decode(Storage::disk('local')->get($pending['path']), true), Auth::user(), false, $pending['remove'], $pending['name']);
            }
        } finally {
            Storage::disk('local')->delete($pending['path']);
        }

        if (! $report['ok'] || ! $report['course_id']) {
            return redirect()->route('studio.import')->withErrors(['file' => collect($report['errors'])->flatten()->implode(' ')]);
        }

        return redirect()->route('studio.course', $report['course_id'])->with('success', __('ui.studio.updated_ok'));
    }

    /** Step 2: really import what was previewed. */
    public function importConfirm(CourseImporter $importer): RedirectResponse
    {
        $pending = session('studio_import');
        abort_unless($pending && str_starts_with($pending['path'], 'imports/') && Storage::disk('local')->exists($pending['path']), 404);
        session()->forget('studio_import');

        try {
            if ($pending['zip'] ?? false) {
                $report = $importer->importBundle(Storage::disk('local')->path($pending['path']), Auth::user(), false, $pending['name']);
            } else {
                $report = $importer->import((array) json_decode(Storage::disk('local')->get($pending['path']), true), Auth::user(), false, $pending['name']);
            }
        } finally {
            Storage::disk('local')->delete($pending['path']);
        }

        return $this->finishImport($report);
    }

    /** Publish / unpublish dates, the review date and the recertification period of a course. */
    public function schedule(Request $request, int $course_id): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);
        $user = Auth::user();
        abort_unless($user->isAdmin() || $user->can('courses.approve') || get_option('lms_settings.instructor_can_publish_course'), 403);

        $data = $request->validate([
            'publish_at' => ['nullable', 'date', 'after:now'],
            'unpublish_at' => ['nullable', 'date', 'after:now'],
            'review_due_at' => ['nullable', 'date', 'after:today'],
            'recertify_months' => ['nullable', 'integer', 'between:1,60'],
        ]);

        $course->forceFill(['publish_at' => $data['publish_at'] ?? null, 'unpublish_at' => $data['unpublish_at'] ?? null, 'review_due_at' => $data['review_due_at'] ?? null])->save();
        LearningItem::forCourse($course)->forceFill(['recertify_months' => $data['recertify_months'] ?? null])->save();

        return back()->with('success', __('ui.studio.schedule_saved'));
    }

    /** One image (course thumbnail) stored as the signed-in user's media; returns its id and a preview URL. */
    public function uploadImage(Request $request, MediaService $media): JsonResponse
    {
        $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.$media->maxSizeKb()]]);

        if ($reason = $media->rejectionReason($request->file('file'))) {
            return response()->json(['message' => $reason], 422);
        }

        $item = $media->store($request->file('file'), Auth::user());

        return response()->json(['id' => $item->id, 'url' => media_image_uri($item)->image_sm]);
    }

    public function saveTemplate(Request $request, int $course_id, CourseExporter $exporter): RedirectResponse
    {
        $course = $this->manageableCourse($course_id);
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', 'in:personal,company,global'],
        ]);

        abort_if($data['scope'] !== 'personal' && ! $user->can('courses.approve'), 403);

        CourseTemplate::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'scope' => $data['scope'],
            'company' => $data['scope'] === 'company' ? $user->company_name : null,
            'user_id' => $user->id,
            'snapshot' => json_encode($exporter->export($course), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        return back()->with('success', __('ui.studio.template_saved'));
    }

    public function useTemplate(int $template_id, CourseImporter $importer): RedirectResponse
    {
        $template = CourseTemplate::visibleTo(Auth::user())->findOrFail($template_id);

        return $this->finishImport($importer->importReusingMedia($template->document(), Auth::user(), 'template: '.$template->name));
    }

    /** @param  array{ok: bool, errors: array<string, list<string>>, course_id: int|null}  $report */
    private function finishImport(array $report): RedirectResponse
    {
        if (! $report['ok'] || ! $report['course_id']) {
            return redirect()->route('studio.import')->withErrors(['file' => collect($report['errors'])->flatten()->implode(' ')]);
        }

        return redirect()->route('studio.course', $report['course_id'])->with('success', __('ui.studio.imported_draft'));
    }
}
