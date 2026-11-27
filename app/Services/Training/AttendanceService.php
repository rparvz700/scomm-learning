<?php

namespace App\Services\Training;

use App\Events\LearningActivityCompleted;
use App\Models\LearningRecord;
use App\Models\Training\TrainingAttendance;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use App\Models\User;
use App\Services\Achievements\AchievementService;
use Illuminate\Support\Facades\RateLimiter;

/** Marking attendance (by PIN or by hand) and keeping the learning record in step. */
class AttendanceService
{
    public const MAX_ATTEMPTS = 5;

    /** Mark a participant present on a day. Returns false when they already were. */
    public function mark(TrainingSession $session, TrainingSessionDay $day, int $userId, string $method, ?int $markedBy = null): bool
    {
        $attendance = TrainingAttendance::firstOrCreate(
            ['session_day_id' => $day->id, 'user_id' => $userId],
            ['method' => $method, 'marked_by' => $markedBy, 'marked_at' => now()],
        );
        $this->refresh($session, $userId);

        return $attendance->wasRecentlyCreated;
    }

    public function unmark(TrainingSession $session, TrainingSessionDay $day, int $userId): void
    {
        TrainingAttendance::where('session_day_id', $day->id)->where('user_id', $userId)->delete();
        $this->refresh($session, $userId);
    }

    /** Re-sync the learning record; announce the completion once. */
    private function refresh(TrainingSession $session, int $userId): void
    {
        $before = $session->item()?->records()->where('user_id', $userId)->value('status');
        $record = $session->syncRecord($userId);
        if ($record && $record->status === LearningRecord::COMPLETED && $before !== LearningRecord::COMPLETED) {
            LearningActivityCompleted::dispatch($record);
        }
        app(AchievementService::class)->touch($userId);
    }

    /** A new random PIN, valid for the given number of minutes. */
    public function generatePin(TrainingSession $session, int $minutes): string
    {
        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $session->forceFill(['attendance_pin' => $pin, 'pin_generated_at' => now(), 'pin_expiry_minutes' => max(1, min($minutes, 720))])->save();

        return $pin;
    }

    public function clearPin(TrainingSession $session): void
    {
        $session->forceFill(['attendance_pin' => null, 'pin_generated_at' => null, 'pin_expiry_minutes' => null])->save();
    }

    public function pinIsLive(TrainingSession $session): bool
    {
        return $session->attendance_pin !== null && $session->pin_generated_at !== null
            && $session->pin_generated_at->copy()->addMinutes((int) ($session->pin_expiry_minutes ?: 0))->isFuture();
    }

    /**
     * A participant checks in with the PIN their trainer gave out. Only today's day can be checked in to.
     *
     * @throws CheckInException
     */
    public function checkIn(TrainingSession $session, User $user, string $pin): TrainingSessionDay
    {
        $key = 'session-checkin:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new CheckInException('throttled');
        }
        if (! TrainingParticipant::where('session_id', $session->id)->where('user_id', $user->id)->exists()) {
            throw new CheckInException('not_enrolled');
        }
        $day = $session->days()->whereDate('date', now()->toDateString())->first();
        if (! $day) {
            throw new CheckInException('no_day_today');
        }
        if (! $this->pinIsLive($session)) {
            throw new CheckInException('no_pin');
        }
        if (! hash_equals((string) $session->attendance_pin, trim($pin))) {
            RateLimiter::hit($key, 60);
            throw new CheckInException('wrong_pin');
        }

        RateLimiter::clear($key);
        $this->mark($session, $day, $user->id, 'pin');

        return $day;
    }
}
