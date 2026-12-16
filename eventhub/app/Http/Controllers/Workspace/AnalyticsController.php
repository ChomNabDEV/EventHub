<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $dateFrom = Carbon::parse($validated['date_from'] ?? now()->subDays(29)->toDateString())->startOfDay();
        $dateTo = Carbon::parse($validated['date_to'] ?? now()->toDateString())->startOfDay();
        if ($dateFrom->diffInDays($dateTo) > 89) {
            throw ValidationException::withMessages(['date_to' => 'Choose a reporting period of 90 days or fewer.']);
        }
        $from = $dateFrom->copy()->startOfDay();
        $to = $dateTo->copy()->endOfDay();
        $eventIds = $organization->events()->select('id');
        $base = Registration::query()->whereIn('event_id', $eventIds)->whereBetween('created_at', [$from, $to]);

        $total = (clone $base)->count();
        $active = (clone $base)->whereIn('status', ['registered', 'checked_in'])->count();
        $checkedIn = (clone $base)->where('status', 'checked_in')->count();
        $cancelled = (clone $base)->where('status', 'cancelled')->count();
        $attendanceRate = $active > 0 ? round(($checkedIn / $active) * 100, 1) : 0;

        $eventPerformance = Event::query()->where('organization_id', $organization->id)
            ->withCount(['registrations as period_registrations_count' => fn ($q) => $q->whereBetween('created_at', [$from, $to])])
            ->withCount(['registrations as period_checked_in_count' => fn ($q) => $q->whereBetween('created_at', [$from, $to])->where('status', 'checked_in')])
            ->orderByDesc('period_registrations_count')->limit(10)->get();

        $byDate = (clone $base)->selectRaw('DATE(created_at) as report_date, COUNT(*) as aggregate')
            ->groupByRaw('DATE(created_at)')->orderBy('report_date')->pluck('aggregate', 'report_date');
        $dailyTrend = collect();
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            $date = $day->format('Y-m-d');
            $dailyTrend->push(['date' => $date, 'label' => $day->format('d M'), 'registrations' => (int) ($byDate[$date] ?? 0)]);
        }
        $maxTrendValue = max(1, (int) $dailyTrend->max('registrations'));

        $stats = compact('total', 'active', 'checkedIn', 'cancelled', 'attendanceRate');
        $filters = ['date_from' => $from->toDateString(), 'date_to' => $to->toDateString()];
        return view('workspace.analytics.index', compact('organization', 'stats', 'filters', 'eventPerformance', 'dailyTrend', 'maxTrendValue'));
    }
}
