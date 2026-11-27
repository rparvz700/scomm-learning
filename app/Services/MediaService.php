<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class MediaService
{
    /** Never accepted, whatever the "allowed file types" setting says: executable or script-capable files. */
    private const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'inc',
        'html', 'htm', 'xhtml', 'shtml', 'svg', 'js', 'mjs', 'exe', 'dll', 'bat', 'cmd', 'com', 'msi',
        'sh', 'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'htaccess', 'ini', 'config',
    ];

    private ?ImageManager $images = null;

    public function maxSizeKb(): int
    {
        return (int) get_option('max_upload_size_kb', 512000); // 500 MB
    }

    /** Human readable reason why a file may not be stored, or null when it is fine. */
    public function rejectionReason(UploadedFile $file): ?string
    {
        $allowed = array_map('trim', array_map('strtolower', explode(',', (string) get_option('allowed_file_types', 'jpeg,png,jpg,pdf,zip,doc,docx,xls,xlsx,ppt,pptx,mp4'))));
        $clientExt = strtolower($file->getClientOriginalExtension());
        $realExt = strtolower((string) $file->guessExtension());

        // The extension the browser sent must be on the allow list, and neither it nor the
        // extension detected from the real content may be an executable/script type
        // (office files are detected as "zip", so the detected type is not required to be allowed).
        if ($clientExt === '' || ! in_array($clientExt, $allowed, true)) {
            return ($clientExt ?: '?').' - '.__('admin.file_types_not_allowed');
        }

        foreach (array_filter([$clientExt, $realExt]) as $ext) {
            if (in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
                return $ext.' - '.__('admin.file_types_not_allowed');
            }
        }

        return null;
    }

    public function store(UploadedFile $file, User $owner): Media
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();
        $mime = (string) $file->getMimeType();
        $size = $file->getSize();

        $slug = unique_slug(strtolower(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file', 'Media');
        $slugExt = $slug.'.'.$ext;
        $disk = current_disk();

        if (str_starts_with($mime, 'image/') && $ext !== 'gif') {
            foreach (config('media.size') as $sizeName => [$width, $height]) {
                $resized = $this->images()->read($file->getRealPath())->cover($width, $height)->encodeByExtension($ext, quality: 90);
                $disk->put("images/{$sizeName}/{$slugExt}", (string) $resized, 'public');
            }
            $disk->putFileAs('images', $file, $slugExt, 'public');
        } elseif (str_starts_with($mime, 'image/')) {
            $disk->putFileAs('images', $file, $slugExt, 'public');
            foreach (array_keys(config('media.size')) as $sizeName) {
                $disk->putFileAs("images/{$sizeName}", $file, $slugExt, 'public');
            }
        } else {
            Storage::disk('media_private')->putFileAs('', $file, $slugExt);
        }

        return Media::create([
            'user_id' => $owner->id,
            'name' => $originalName,
            'slug' => $slug,
            'slug_ext' => $slugExt,
            'file_size' => $size,
            'mime_type' => $mime,
            'metadata' => str_starts_with($mime, 'video/') ? json_encode($this->videoMetadata($file->getRealPath())) : null,
        ]);
    }

    /** Absolute path of the stored original, or null. Looks in private storage first, then the legacy public folder. */
    public function path(Media $media): ?string
    {
        if (str_starts_with((string) $media->mime_type, 'image/')) {
            $disk = current_disk();

            return $disk->exists('images/'.$media->slug_ext) ? $disk->path('images/'.$media->slug_ext) : null;
        }

        foreach ([Storage::disk('media_private'), current_disk()] as $disk) {
            if ($disk->exists($media->slug_ext)) {
                return $disk->path($media->slug_ext);
            }
        }

        return null;
    }

    /** Types a browser may render inline; everything else is always a download. */
    public function isInlineType(Media $media): bool
    {
        return (bool) preg_match('#^(video|audio)/|^application/pdf$#', (string) $media->mime_type);
    }

    public function delete(Media $media): void
    {
        $disk = current_disk();

        if (str_starts_with((string) $media->mime_type, 'image/')) {
            foreach (array_keys(config('media.size')) as $sizeName) {
                $disk->delete("images/{$sizeName}/{$media->slug_ext}");
            }
            $disk->delete("images/{$media->slug_ext}");
        }
        $disk->delete($media->slug_ext); // legacy location of non-image files
        Storage::disk('media_private')->delete($media->slug_ext);

        $media->delete();
    }

    /** Duration and resolution of a video, read with getID3. */
    public function videoMetadata(string $path): array
    {
        $info = (new \getID3)->analyze($path);

        return array_filter([
            'duration' => isset($info['playtime_seconds']) ? (int) round($info['playtime_seconds']) : null,
            'width' => $info['video']['resolution_x'] ?? null,
            'height' => $info['video']['resolution_y'] ?? null,
            'format' => $info['fileformat'] ?? null,
        ]);
    }

    private function images(): ImageManager
    {
        return $this->images ??= new ImageManager(new Driver);
    }
}
