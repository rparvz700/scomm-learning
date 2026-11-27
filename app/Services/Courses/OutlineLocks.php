<?php

namespace App\Services\Courses;

use App\Models\Content;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Short edit locks on outline items so two co-instructors never overwrite each other. A lock lives 2 minutes and is renewed while the editor is open. */
class OutlineLocks
{
    public const TTL_SECONDS = 120;

    /** Take (or renew) the lock. Returns null when someone else holds it, otherwise the holder is the user. */
    public function acquire(Content $item, User $user): ?User
    {
        $now = now();
        $row = DB::table('outline_locks')->where('content_id', $item->id)->first();

        if ($row && $row->user_id !== $user->id && $row->expires_at > $now) {
            return User::find($row->user_id);
        }

        try {
            DB::table('outline_locks')->updateOrInsert(
                ['content_id' => $item->id],
                ['course_id' => $item->course_id, 'user_id' => $user->id, 'expires_at' => $now->copy()->addSeconds(self::TTL_SECONDS), 'created_at' => $now, 'updated_at' => $now],
            );
        } catch (UniqueConstraintViolationException) {
            return User::find(DB::table('outline_locks')->where('content_id', $item->id)->value('user_id'));
        }

        return null;
    }

    public function release(int $contentId, User $user): void
    {
        DB::table('outline_locks')->where('content_id', $contentId)->where('user_id', $user->id)->delete();
    }

    /** Who (other than $user) currently holds a live lock, keyed by content id. @return array<int, string> content id => name */
    public function heldByOthers(int $courseId, User $user): array
    {
        $rows = DB::table('outline_locks')->where('course_id', $courseId)->where('user_id', '!=', $user->id)->where('expires_at', '>', now())->get();
        $names = User::whereIn('id', $rows->pluck('user_id'))->pluck('name', 'id');

        return $rows->mapWithKeys(fn ($r) => [$r->content_id => (string) ($names[$r->user_id] ?? '?')])->all();
    }

    public function renewMine(int $courseId, User $user): void
    {
        DB::table('outline_locks')->where('course_id', $courseId)->where('user_id', $user->id)->update(['expires_at' => now()->addSeconds(self::TTL_SECONDS)]);
    }

    /** Name of the person blocking an edit, or null when the item is free for $user. */
    public function blockedBy(int $contentId, User $user): ?string
    {
        $row = DB::table('outline_locks')->where('content_id', $contentId)->where('user_id', '!=', $user->id)->where('expires_at', '>', now())->first();

        return $row ? (string) User::whereKey($row->user_id)->value('name') : null;
    }
}
