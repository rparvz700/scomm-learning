<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off: videos/documents uploaded before the upgrade sit in public/uploads where anyone with the URL can fetch
 * them. Move them to storage/app/private/media (served through MediaStreamController instead).
 */
class MovePrivateMedia extends Command
{
    protected $signature = 'lms:move-private-media {--dry-run : List what would be moved}';

    protected $description = 'Move non-image uploads from public/uploads to private storage';

    public function handle(): int
    {
        $public = Storage::disk(config('lms.media_disk'));
        $private = Storage::disk('media_private');
        $moved = 0;

        Media::query()->where(fn ($q) => $q->whereNull('mime_type')->orWhere('mime_type', 'not like', 'image/%'))
            ->chunkById(200, function ($items) use ($public, $private, &$moved) {
                foreach ($items as $media) {
                    if (! $media->slug_ext || ! $public->exists($media->slug_ext)) {
                        continue;
                    }

                    $this->line("{$media->slug_ext}  ({$media->mime_type})");
                    $moved++;

                    if ($this->option('dry-run')) {
                        continue;
                    }

                    $private->put($media->slug_ext, $public->readStream($media->slug_ext));
                    $public->delete($media->slug_ext);
                }
            });

        $this->info($moved.' file(s) '.($this->option('dry-run') ? 'would be moved.' : 'moved to private storage.'));

        return self::SUCCESS;
    }
}
