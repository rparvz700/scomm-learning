<?php

namespace App\Services\Courses;

use App\Models\Course;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * A course as ONE file: course.json (the structure, pointing at files by key), assets/ (the uploaded files themselves: videos, PDFs,
 * images, captions) and manifest.json (sizes and SHA-256 of every file). Importing it recreates the course with everything attached.
 *
 * Opening a bundle treats it as hostile input: entry names are checked (no path tricks), counts and sizes are capped, the real number of
 * bytes written is counted (not the sizes the archive claims), and every file is checked against its checksum.
 */
class CourseBundle
{
    public const FORMAT = 'summit-course-bundle';

    public function __construct(private readonly CourseExporter $exporter, private readonly MediaService $media) {}

    /**
     * Write the bundle for a course.
     *
     * @return array{files: int, bytes: int, missing: list<string>}
     */
    public function build(Course $course, string $zipPath): array
    {
        $document = $this->exporter->export($course);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BundleException('The bundle file could not be created.');
        }

        $missing = [];
        $bytes = 0;
        $kept = [];

        foreach ($document['assets'] as $asset) {
            $media = Media::find((int) Str::after($asset['key'], 'a-'));
            $path = $media ? $this->media->path($media) : null;

            if (! $path || ! is_file($path)) {
                $missing[] = (string) ($asset['filename'] ?? $asset['key']);

                continue;
            }

            $entry = 'assets/'.$asset['key'].'-'.$this->safeName((string) $asset['filename']);
            $zip->addFile($path, $entry);
            $zip->setCompressionName($entry, in_array($asset['kind'], ['video', 'audio'], true) || str_starts_with((string) $asset['mime'], 'image/') ? ZipArchive::CM_STORE : ZipArchive::CM_DEFLATE);

            $asset['file'] = $entry;
            $asset['sha256'] = hash_file('sha256', $path);
            $asset['bytes'] = filesize($path);
            $bytes += (int) $asset['bytes'];
            $kept[] = $asset;
        }

        $document['assets'] = $kept;

        $zip->addFromString('course.json', json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('manifest.json', json_encode([
            'format' => self::FORMAT,
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'course_uid' => $course->uid,
            'files' => array_map(fn ($a) => ['key' => $a['key'], 'file' => $a['file'], 'bytes' => $a['bytes'], 'sha256' => $a['sha256']], $kept),
            'missing' => $missing,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if (! $zip->close() || ! is_file($zipPath)) {
            throw new BundleException('The bundle file could not be written.');
        }

        return ['files' => count($kept), 'bytes' => $bytes, 'missing' => $missing];
    }

    /**
     * Safely unpack a bundle into a temporary folder.
     *
     * @return array{document: array<string, mixed>, files: array<string, string>, dir: string, bytes: int}
     */
    public function open(string $zipPath): array
    {
        $maxBytes = (int) config('lms.bundle.max_mb', 2048) * 1024 * 1024;
        $maxFiles = (int) config('lms.bundle.max_files', 3000);

        $zip = new ZipArchive;
        if (! is_file($zipPath) || $zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new BundleException('This is not a valid .zip file.');
        }

        if ($zip->numFiles < 1 || $zip->numFiles > $maxFiles) {
            $zip->close();
            throw new BundleException('The bundle has an unexpected number of files.');
        }

        $dir = storage_path('app/private/bundles/'.Str::uuid());
        File::ensureDirectoryExists($dir.'/assets');

        $stream = $out = null;

        try {
            $total = 0;
            $json = null;
            $names = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);

                if (str_ends_with($name, '/')) {
                    continue;   // folder entries
                }
                if ($name !== 'course.json' && $name !== 'manifest.json' && ! preg_match('#^assets/[A-Za-z0-9][A-Za-z0-9._-]{0,200}$#', $name)) {
                    throw new BundleException("The bundle contains an entry that is not allowed: {$name}");
                }

                $stream = $zip->getStream($name);
                if (! $stream) {
                    throw new BundleException("The bundle entry {$name} cannot be read.");
                }

                $target = $name === 'course.json' || $name === 'manifest.json' ? null : $dir.'/'.$name;
                $out = $target ? fopen($target, 'wb') : fopen('php://temp', 'w+b');
                $written = 0;
                while (! feof($stream)) {
                    $chunk = fread($stream, 1024 * 1024);
                    if ($chunk === false) {
                        break;
                    }
                    $written += strlen($chunk);
                    $total += strlen($chunk);
                    if ($total > $maxBytes || ($target === null && $written > 20 * 1024 * 1024)) {
                        throw new BundleException('The bundle is larger than this portal accepts.');
                    }
                    fwrite($out, $chunk);
                }
                fclose($stream);

                if ($name === 'course.json') {
                    rewind($out);
                    $json = (string) stream_get_contents($out);
                } elseif ($target) {
                    $names[$name] = $target;
                }
                fclose($out);
            }
            $zip->close();

            $document = $json !== null ? json_decode($json, true) : null;
            if (! is_array($document)) {
                throw new BundleException('The bundle has no readable course.json.');
            }

            $files = [];
            foreach ((array) ($document['assets'] ?? []) as $asset) {
                $entry = $asset['file'] ?? null;
                if (! is_string($entry) || ! isset($names[$entry])) {
                    continue;   // listed but not included: reported as missing later
                }
                if (! empty($asset['sha256']) && ! hash_equals((string) $asset['sha256'], hash_file('sha256', $names[$entry]))) {
                    throw new BundleException('A file in the bundle is damaged: '.($asset['filename'] ?? $entry));
                }
                $files[(string) $asset['key']] = $names[$entry];
            }

            return ['document' => $document, 'files' => $files, 'dir' => $dir, 'bytes' => $total];
        } catch (\Throwable $e) {
            foreach ([$stream, $out] as $handle) {
                is_resource($handle) && fclose($handle);   // an open file would keep the folder from being removed on Windows
            }
            try {
                $zip->close();
            } catch (\ValueError) {
                // already closed
            }
            File::deleteDirectory($dir);

            throw $e instanceof BundleException ? $e : new BundleException('The bundle could not be read.', 0, $e);
        }
    }

    public function cleanup(string $dir): void
    {
        if (str_starts_with($dir, storage_path('app/private/bundles/'))) {
            File::deleteDirectory($dir);
        }
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($name)) ?: 'file';

        return Str::limit(ltrim($name, '.-'), 120, '') ?: 'file';
    }
}
