<?php

namespace App\Http\Controllers;

use App\Models\SiteVisit;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    private const CHART_DAYS = 30;

    public function __invoke(): View
    {
        return view('superadmin.dashboard', [
            'visitorCount' => SiteVisit::query()->count(),
            'waitlistCount' => User::query()->where('status', 'pending')->count(),
            'activeUserCount' => User::query()->where('status', 'active')->count(),
            'registrationChart' => $this->registrationChart(),
        ]);
    }

    /**
     * @return array{labels: list<string>, counts: list<int>, total: int}
     */
    private function registrationChart(): array
    {
        $start = today()->subDays(self::CHART_DAYS - 1);

        $counts = User::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $series = [];

        foreach (CarbonPeriod::create($start, today()) as $date) {
            $labels[] = $date->format('M j');
            $series[] = (int) ($counts[$date->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'counts' => $series, 'total' => array_sum($series)];
    }
}
