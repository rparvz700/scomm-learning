<?php

namespace App\Http\Controllers;

use App\Models\Enroll;
use App\Support\Navigation;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * The landing page of a Manage group: to-do counts, quick actions, and every tool of the group in sections.
 * L&D adds the enrolment history of the month.
 */
class ManageController extends Controller
{
    public function show(string $group)
    {
        $user = Auth::user();
        abort_unless(in_array($group, Navigation::groups($user), true), 404);

        return view('themes.summit.manage.landing', [
            'group' => $group, 'sections' => Navigation::sections($user, $group), 'quick' => Navigation::quickActions($user, $group),
            'chart' => $group === 'lnd' ? $this->enrolmentsThisMonth() : null,
        ]);
    }

    /** New enrolments per day this month, all courses. @return array<string, int> */
    private function enrolmentsThisMonth(): array
    {
        return Cache::remember('manage-enrolments-month:'.now()->format('Y-m-d'), 300, function () {
            $start = now()->startOfMonth();
            $end = now()->endOfMonth();

            $perDay = Enroll::query()
                ->where('status', 'success')
                ->whereBetween('enrolled_at', [$start, $end])
                ->selectRaw('DATE(enrolled_at) as day, COUNT(*) as total')
                ->groupBy('day')
                ->pluck('total', 'day');

            $chart = [];
            foreach (CarbonPeriod::create($start, $end) as $day) {
                $chart[$day->format('d M')] = (int) ($perDay[$day->format('Y-m-d')] ?? 0);
            }

            return $chart;
        });
    }
}
