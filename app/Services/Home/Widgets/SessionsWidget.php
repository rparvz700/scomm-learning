<?php

namespace App\Services\Home\Widgets;

use App\Contracts\HomeWidget;
use App\Models\Training\TrainingParticipant;
use App\Models\Training\TrainingSession;
use App\Models\User;

/** The next few live sessions in the organisation (information only; there is no self-enrolment). Your own are marked and link through. */
class SessionsWidget implements HomeWidget
{
    public function key(): string
    {
        return 'sessions';
    }

    public function data(User $user): ?array
    {
        $sessions = TrainingSession::where('status', 'published')->whereRaw('coalesce(ends_at, starts_at) >= ?', [now()])->whereNotNull('starts_at')
            ->orderBy('starts_at')->limit((int) config('home.sessions_count', 4))->get();
        if ($sessions->isEmpty()) {
            return null;
        }
        $mine = TrainingParticipant::where('user_id', $user->id)->whereIn('session_id', $sessions->pluck('id'))->pluck('session_id')->flip();
        $manage = $user->can('sessions.manage');

        return ['items' => $sessions->map(fn (TrainingSession $s) => ['session' => $s, 'mine' => $mine->has($s->id), 'link' => $manage || $mine->has($s->id)])->all()];
    }
}
