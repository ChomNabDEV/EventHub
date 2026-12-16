<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        [$from, $to] = $this->dateWindow($filters);
        $registrationQuery = $this->registrationQuery($filters, $from, $to);

        $totalRegistrations = (clone $registrationQuery)->count();
        $activeRegistrations = (clone $registrationQuery)
            ->whereIn('registrations.status', ['registered', 'checked_in'])
            ->count();
        $checkedInRegistrations = (clone $registrationQuery)
            ->where('registrations.status', 'checked_in')
            ->count();
        $cancelledRegistrations = (clone $registrationQuery)
            ->where('registrations.status', 'cancelled')
            ->count();
        $pendingRegistrations = (clone $registrationQuery)
            ->where('registrations.status', 'registered')
            ->count();

        $eventsQuery = Event::query()->withCount([
            'registrations as total_registrations_count' => fn ($query) => $query->whereBetween('created_at', [$from, $to]),
            'registrations as active_registrations_count' => fn ($query) => $query
                ->whereBetween('created_at', [$from, $to])
                ->whereIn('status', ['registered', 'checked_in']),
            'registrations as checked_in_count' => fn ($query) => $query
                ->whereBetween('created_at', [$from, $to])
                ->where('status', 'checked_in'),
            'registrations as cancelled_count' => fn ($query) => $query
                ->whereBetween('created_at', [$from, $to])
                ->where('status', 'cancelled'),
        ]);

        if ($filters['event_id']) {
            $eventsQuery->whereKey($filters['event_id']);
        } else {
            $eventsQuery->whereHas('registrations', fn ($query) => $query->whereBetween('created_at', [$from, $to]));
        }

        $allEventPerformance = $eventsQuery
            ->orderByDesc('active_registrations_count')
            ->orderBy('starts_at')
            ->get();

        $capacityTotal = (int) $allEventPerformance->sum('capacity');
        $capacityUsed = (int) $allEventPerformance->sum('active_registrations_count');
        $capacityUtilization = $capacityTotal > 0
            ? round(($capacityUsed / $capacityTotal) * 100, 1)
            : 0.0;

        $eventPerformance = $allEventPerformance->take(10)->map(function (Event $event): Event {
            $event->setAttribute(
                'capacity_fill_rate',
                $event->capacity > 0
                    ? min(100, round(($event->active_registrations_count / $event->capacity) * 100, 1))
                    : 0.0,
            );
            $event->setAttribute(
                'attendance_rate',
                $event->active_registrations_count > 0
                    ? round(($event->checked_in_count / $event->active_registrations_count) * 100, 1)
                    : 0.0,
            );

            return $event;
        });

        $registrationsByDate = (clone $registrationQuery)
            ->whereIn('registrations.status', ['registered', 'checked_in'])
            ->selectRaw('DATE(registrations.created_at) as report_date, COUNT(*) as aggregate')
            ->groupByRaw('DATE(registrations.created_at)')
            ->orderBy('report_date')
            ->pluck('aggregate', 'report_date');

        // Check-ins are plotted by the actual check-in timestamp, which may differ
        // from the registration date. Both series use the same selected event scope.
        $checkInsByDate = Registration::query()
            ->when($filters['event_id'], fn ($query) => $query->where('event_id', $filters['event_id']))
            ->where('status', 'checked_in')
            ->whereBetween('checked_in_at', [$from, $to])
            ->selectRaw('DATE(checked_in_at) as report_date, COUNT(*) as aggregate')
            ->groupByRaw('DATE(checked_in_at)')
            ->orderBy('report_date')
            ->pluck('aggregate', 'report_date');

        $dailyTrend = collect();
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            $date = $day->format('Y-m-d');
            $dailyTrend->push([
                'date' => $date,
                'label' => $day->format('d M'),
                'registrations' => (int) ($registrationsByDate[$date] ?? 0),
                'check_ins' => (int) ($checkInsByDate[$date] ?? 0),
            ]);
        }

        $monthlyTrend = $dailyTrend
            ->groupBy(fn (array $point): string => Carbon::parse($point['date'])->format('Y-m'))
            ->map(function (Collection $points, string $month): array {
                return [
                    'label' => Carbon::createFromFormat('Y-m', $month)->format('M Y'),
                    'registrations' => (int) $points->sum('registrations'),
                    'check_ins' => (int) $points->sum('check_ins'),
                ];
            })
            ->values();

        $maxTrendValue = max(
            1,
            (int) $dailyTrend->max('registrations'),
            (int) $dailyTrend->max('check_ins'),
        );

        $recentActivity = (clone $registrationQuery)
            ->with('event:id,title')
            ->latest('registrations.created_at')
            ->limit(8)
            ->get();

        $events = Event::query()->orderBy('title')->get(['id', 'title']);
        $attendanceRate = $activeRegistrations > 0
            ? round(($checkedInRegistrations / $activeRegistrations) * 100, 1)
            : 0.0;
        $pendingShare = $totalRegistrations > 0 ? round(($pendingRegistrations / $totalRegistrations) * 100, 1) : 0.0;
        $checkedInShare = $totalRegistrations > 0 ? round(($checkedInRegistrations / $totalRegistrations) * 100, 1) : 0.0;

        $stats = [
            'total' => $totalRegistrations,
            'active' => $activeRegistrations,
            'pending' => $pendingRegistrations,
            'checked_in' => $checkedInRegistrations,
            'cancelled' => $cancelledRegistrations,
            'events' => $allEventPerformance->count(),
            'attendance_rate' => $attendanceRate,
            'capacity_utilization' => $capacityUtilization,
            'capacity_total' => $capacityTotal,
            'capacity_used' => $capacityUsed,
            'pending_share' => $pendingShare,
            'checked_in_share' => $checkedInShare,
        ];

        return view('admin.analytics.index', compact(
            'filters',
            'from',
            'to',
            'stats',
            'dailyTrend',
            'monthlyTrend',
            'maxTrendValue',
            'eventPerformance',
            'recentActivity',
            'events',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        [$from, $to] = $this->dateWindow($filters);
        $filename = 'eventhub-analytics-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters, $from, $to): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // UTF-8 BOM helps Excel and similar spreadsheet apps render Khmer text.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Event',
                'Event date',
                'Venue',
                'Attendee name',
                'Email',
                'Phone',
                'Ticket code',
                'Registration status',
                'Registered at',
                'Checked in at',
            ]);

            $this->registrationQuery($filters, $from, $to)
                ->with('event:id,title,starts_at,venue')
                ->orderBy('registrations.id')
                ->chunk(500, function ($registrations) use ($output): void {
                    foreach ($registrations as $registration) {
                        fputcsv($output, [
                            $registration->event?->title ?? '',
                            $registration->event?->starts_at?->format('Y-m-d H:i:s') ?? '',
                            $registration->event?->venue ?? '',
                            $registration->full_name,
                            $registration->email,
                            $registration->phone ?? '',
                            $registration->ticket_code,
                            $registration->status,
                            $registration->created_at?->format('Y-m-d H:i:s') ?? '',
                            $registration->checked_in_at?->format('Y-m-d H:i:s') ?? '',
                        ]);
                    }
                });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $dateFrom = $validated['date_from'] ?? now()->subDays(29)->toDateString();
        $dateTo = $validated['date_to'] ?? ($request->filled('date_from') ? $dateFrom : now()->toDateString());
        $fromDate = Carbon::parse($dateFrom)->startOfDay();
        $toDate = Carbon::parse($dateTo)->startOfDay();

        // Compare calendar-day boundaries, not the end-of-day timestamp,
        // so an inclusive 90-day range is accepted as intended.
        if ($fromDate->diffInDays($toDate) > 89) {
            throw ValidationException::withMessages([
                'date_to' => 'Please choose a reporting period of 90 days or fewer.',
            ]);
        }

        return [
            'date_from' => $fromDate->toDateString(),
            'date_to' => $toDate->toDateString(),
            'event_id' => $validated['event_id'] ?? '',
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function dateWindow(array $filters): array
    {
        return [
            Carbon::parse($filters['date_from'])->startOfDay(),
            Carbon::parse($filters['date_to'])->endOfDay(),
        ];
    }

    private function registrationQuery(array $filters, Carbon $from, Carbon $to)
    {
        return Registration::query()
            ->select('registrations.*')
            ->whereBetween('registrations.created_at', [$from, $to])
            ->when($filters['event_id'], fn ($query) => $query->where('registrations.event_id', $filters['event_id']));
    }
}
