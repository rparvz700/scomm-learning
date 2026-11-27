<?php

namespace App\Services\Training;

use App\Models\Training\TrainingSession;
use App\Models\Training\TrainingSessionDay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Finds sessions that book the same trainer or the same place at overlapping times. Only ever a warning for L&D. */
class ClashFinder
{
    /**
     * @return list<array{kind: 'trainer'|'location', session: TrainingSession, date: string}>
     */
    public function find(TrainingSession $session): array
    {
        $days = $session->days()->get();
        $trainerId = $session->trainer_id;
        $place = $session->mode === 'online' ? '' : mb_strtolower(trim((string) $session->location));
        if ($days->isEmpty() || (! $trainerId && $place === '')) {
            return [];
        }

        $dates = $days->map(fn ($d) => $d->date->toDateString());
        $others = TrainingSessionDay::whereBetween('date', [$dates->min().' 00:00:00', $dates->max().' 23:59:59'])->where('session_id', '!=', $session->id)->get();
        $sessions = TrainingSession::whereIn('id', $others->pluck('session_id'))->where('status', '!=', 'cancelled')->get()->keyBy('id');

        $found = [];
        foreach ($days as $mine) {
            foreach ($others as $theirs) {
                $other = $sessions->get($theirs->session_id);
                if (! $other || ! $theirs->date->isSameDay($mine->date) || ! $this->overlap($mine, $theirs)) {
                    continue;
                }
                $date = $mine->date->toDateString();
                if ($trainerId && (int) $other->trainer_id === (int) $trainerId) {
                    $found[] = ['kind' => 'trainer', 'session' => $other, 'date' => $date];
                }
                if ($place !== '' && $other->mode !== 'online' && mb_strtolower(trim((string) $other->location)) === $place) {
                    $found[] = ['kind' => 'location', 'session' => $other, 'date' => $date];
                }
            }
        }

        return $found;
    }

    /** A day without times is treated as the whole day. */
    private function overlap(TrainingSessionDay $a, TrainingSessionDay $b): bool
    {
        [$a1, $a2] = [$a->starts_at ?: '00:00:00', $a->ends_at ?: '23:59:59'];
        [$b1, $b2] = [$b->starts_at ?: '00:00:00', $b->ends_at ?: '23:59:59'];

        return $a1 < $b2 && $b1 < $a2;
    }

    /**
     * Human readable lines for the flash / form banner.
     *
     * @param  list<array{kind: string, session: TrainingSession, date: string}>  $clashes
     * @return Collection<int, string>
     */
    public function lines(array $clashes): Collection
    {
        return collect($clashes)->map(fn ($c) => __('ui.sessions.clash_'.$c['kind'], ['title' => $c['session']->title, 'date' => Carbon::parse($c['date'])->translatedFormat('j M Y')]))->unique()->values();
    }
}
