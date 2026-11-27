<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Content;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Str;

class AttachmentService
{
    /**
     * Attach uploaded media to a lecture/assignment. Instructors can only attach files they
     * uploaded themselves; administrators can attach any file.
     *
     * @param  array<int|string>  $mediaIds
     */
    public function attachMedia(Content $item, array $mediaIds, int $userId): int
    {
        $mediaIds = array_filter($mediaIds);
        if (! $mediaIds) {
            return 0;
        }

        $user = User::find($userId);

        $allowed = Media::query()
            ->whereIn('id', $mediaIds)
            ->when(! $user?->isAdmin(), fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        foreach ($allowed as $mediaId) {
            Attachment::create([
                'belongs_course_id' => $item->course_id,
                'content_id' => $item->id,
                'user_id' => $userId,
                'media_id' => $mediaId,
                'hash_id' => Str::lower(Str::random(40)),
            ]);
        }

        return $allowed->count();
    }
}
