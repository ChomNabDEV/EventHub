@extends('admin.layouts.app')

@section('title', 'Business Intelligence')
@section('breadcrumb', 'Analytics')

@section('content')
    @php
        $maxMonthlyValue = max(1, (int) $monthlyTrend->max('registrations'));
        $rangeLabel = $from->format('d M Y').' – '.$to->format('d M Y');
    @endphp

    <div class="analytics-page">
        <div class="page-heading analytics-heading">
            <div>
                <span class="eyebrow">EVENT PERFORMANCE & BUSINESS INSIGHTS</span>
                <h1>Business intelligence <span class="heading-wave">✦</span></h1>
                <p>Understand registrations, attendance, capacity and event performance.</p>
                <p class="analytics-khmer" lang="km" style="margin-top:7px;color:#8a98aa;font-size:11px">ទិន្នន័យសម្រាប់វាស់វែងលទ្ធផលព្រឹត្តិការណ៍ និងការចូលរួមរបស់អ្នកចុះឈ្មោះ។</p>
            </div>
            <div class="analytics-heading-actions">
                <a href="{{ route('admin.analytics.export', $filters) }}" class="button button-secondary">↓ Export CSV</a>
                <button type="button" class="button button-primary" data-print-analytics>Print report ↗</button>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.analytics.index') }}" class="analytics-filters">
            <div class="analytics-filter-field"><label for="date_from">From date</label><input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}" required></div>
            <div class="analytics-filter-field"><label for="date_to">To date</label><input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}" min="{{ $filters['date_from'] }}" required></div>
            <div class="analytics-filter-field">
                <label for="event_id">Event</label>
                <select id="event_id" name="event_id"><option value="">All events</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected((string) $filters['event_id'] === (string) $event->id)>{{ $event->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="analytics-filter-actions"><button type="submit" class="button button-primary">Apply filters</button><a href="{{ route('admin.analytics.index') }}" class="button button-secondary">Reset</a></div>
        </form>

        <section class="analytics-kpi-grid" aria-label="Report summary">
            <article class="analytics-kpi analytics-kpi--teal"><div class="analytics-kpi-top"><span>Total registrations</span><span class="analytics-kpi-icon">♧</span></div><div class="analytics-kpi-value">{{ number_format($stats['total']) }}</div><div class="analytics-kpi-foot">All records created in this period</div></article>
            <article class="analytics-kpi analytics-kpi--blue"><div class="analytics-kpi-top"><span>Active participants</span><span class="analytics-kpi-icon">◎</span></div><div class="analytics-kpi-value">{{ number_format($stats['active']) }}</div><div class="analytics-kpi-foot">Registered and checked-in · not cancelled</div></article>
            <article class="analytics-kpi analytics-kpi--purple"><div class="analytics-kpi-top"><span>Attendance rate</span><span class="analytics-kpi-icon">✓</span></div><div class="analytics-kpi-value">{{ number_format($stats['attendance_rate'], 1) }}%</div><div class="analytics-kpi-foot">{{ number_format($stats['checked_in']) }} checked in of {{ number_format($stats['active']) }} active</div></article>
            <article class="analytics-kpi analytics-kpi--amber"><div class="analytics-kpi-top"><span>Capacity utilization</span><span class="analytics-kpi-icon">◫</span></div><div class="analytics-kpi-value">{{ number_format($stats['capacity_utilization'], 1) }}%</div><div class="analytics-kpi-foot">{{ number_format($stats['capacity_used']) }} active bookings of {{ number_format($stats['capacity_total']) }} seats</div></article>
        </section>

        <section class="analytics-grid">
            <article class="analytics-panel">
                <div class="analytics-panel-heading"><div><h2>Registration & check-in trends</h2><p>{{ $rangeLabel }} · daily activity for the selected event scope</p></div><div class="analytics-legend"><span><i class="legend-signups"></i>Registrations</span><span><i class="legend-checkins"></i>Check-ins</span></div></div>
                <div class="analytics-chart-scroll"><div class="analytics-bars" data-analytics-chart role="img" aria-label="Daily registrations and check-ins for {{ $rangeLabel }}">
                    @foreach ($dailyTrend as $point)
                        <div class="analytics-day"><div class="analytics-bar-pair"><span class="analytics-bar analytics-bar-signups" style="height:{{ max(2, ($point['registrations'] / $maxTrendValue) * 100) }}%" title="{{ $point['registrations'] }} registrations on {{ $point['date'] }}"></span><span class="analytics-bar analytics-bar-checkins" style="height:{{ max(2, ($point['check_ins'] / $maxTrendValue) * 100) }}%" title="{{ $point['check_ins'] }} check-ins on {{ $point['date'] }}"></span></div><span class="analytics-day-label">{{ $loop->first || $loop->last || $loop->iteration % 5 === 0 ? $point['label'] : '' }}</span></div>
                    @endforeach
                </div></div>
                @if ($stats['total'] === 0)<div class="analytics-empty">No registrations were recorded in this reporting period.</div>@endif
            </article>

            <article class="analytics-panel">
                <div class="analytics-panel-heading"><div><h2>Registration status</h2><p>Current status of registrations created in this period.</p></div></div>
                <div class="analytics-donut-wrap">
                    <div class="analytics-donut" style="background:conic-gradient(#1ab99d 0 {{ $stats['pending_share'] }}%,#628ee5 {{ $stats['pending_share'] }}% {{ $stats['pending_share'] + $stats['checked_in_share'] }}%,#dca34e {{ $stats['pending_share'] + $stats['checked_in_share'] }}% 100%)" role="img" aria-label="Registration status distribution"><div class="analytics-donut-center"><strong>{{ number_format($stats['total']) }}</strong><span>Records</span></div></div>
                    <div class="analytics-donut-legend"><div><i class="dot-pending"></i><span>Registered</span><strong>{{ number_format($stats['pending']) }}</strong></div><div><i class="dot-checked"></i><span>Checked in</span><strong>{{ number_format($stats['checked_in']) }}</strong></div><div><i class="dot-cancelled"></i><span>Cancelled</span><strong>{{ number_format($stats['cancelled']) }}</strong></div></div>
                </div>
            </article>
        </section>

        <section class="analytics-grid">
            <article class="analytics-panel">
                <div class="analytics-panel-heading"><div><h2>Monthly performance</h2><p>Confirmed registrations grouped by month within the selected period.</p></div></div>
                @if ($monthlyTrend->isNotEmpty())<div class="analytics-monthly">
                    @foreach ($monthlyTrend as $month)<div class="analytics-month-row"><span class="analytics-month-label">{{ $month['label'] }}</span><div class="analytics-month-track"><div class="analytics-month-fill" style="width:{{ ($month['registrations'] / $maxMonthlyValue) * 100 }}%"></div></div><strong class="analytics-month-value">{{ number_format($month['registrations']) }}</strong></div>@endforeach
                </div>@else<div class="analytics-empty">Monthly registration data will appear here.</div>@endif
            </article>
            <article class="analytics-panel">
                <div class="analytics-panel-heading"><div><h2>Report snapshot</h2><p>Selected reporting scope.</p></div></div>
                <div class="analytics-monthly"><div class="analytics-month-row"><span class="analytics-month-label">Period</span><strong style="grid-column:span 2;text-align:right;color:#3c4b61;font-size:9px">{{ $rangeLabel }}</strong></div><div class="analytics-month-row"><span class="analytics-month-label">Events</span><strong style="grid-column:span 2;text-align:right;color:#3c4b61;font-size:10px">{{ number_format($stats['events']) }}</strong></div><div class="analytics-month-row"><span class="analytics-month-label">Pending</span><strong style="grid-column:span 2;text-align:right;color:#3c4b61;font-size:10px">{{ number_format($stats['pending']) }}</strong></div><div class="analytics-month-row"><span class="analytics-month-label">Cancelled</span><strong style="grid-column:span 2;text-align:right;color:#3c4b61;font-size:10px">{{ number_format($stats['cancelled']) }}</strong></div></div>
                <div class="analytics-note" style="margin-top:16px">Attendance rate is calculated as checked-in participants divided by active registrations. Cancelled registrations are excluded. This report measures registration and attendance activity; it does not represent revenue.</div>
            </article>
        </section>

        <section class="analytics-panel">
            <div class="analytics-panel-heading"><div><h2>Event performance comparison</h2><p>Top events by active registrations in the selected period · up to 10 events.</p></div><a href="{{ route('admin.events.index') }}" class="text-link">Manage events →</a></div>
            @if ($eventPerformance->isNotEmpty())<div class="table-wrap"><table class="analytics-event-table"><thead><tr><th>Event</th><th>Event date</th><th>Active / capacity</th><th>Attendance</th><th>Cancelled</th></tr></thead><tbody>
                @foreach ($eventPerformance as $event)
                    <tr><td><div class="analytics-event-name"><strong>{{ $event->title }}</strong><span>{{ $event->venue }}</span></div></td><td>{{ $event->starts_at?->format('d M Y') ?? '—' }}</td><td class="analytics-progress-cell"><div class="analytics-progress-head"><span>{{ number_format($event->active_registrations_count) }} / {{ number_format($event->capacity) }}</span><strong>{{ number_format($event->capacity_fill_rate, 1) }}%</strong></div><div class="analytics-progress-track"><div class="analytics-progress-fill" style="width:{{ $event->capacity_fill_rate }}%"></div></div></td><td>{{ number_format($event->attendance_rate, 1) }}%</td><td>{{ number_format($event->cancelled_count) }}</td></tr>
                @endforeach
            </tbody></table></div>@else<div class="analytics-empty">No event registrations match this reporting period and filter.</div>@endif
        </section>

        <section class="analytics-panel">
            <div class="analytics-panel-heading"><div><h2>Registration activity</h2><p>Latest records created in the selected period.</p></div><a href="{{ route('admin.registrations.index', ['event_id' => $filters['event_id']]) }}" class="text-link">Open registrations →</a></div>
            @if ($recentActivity->isNotEmpty())<div class="analytics-activity">
                @foreach ($recentActivity as $registration)<div class="analytics-activity-row"><div class="analytics-activity-avatar">{{ mb_substr($registration->full_name, 0, 1) }}</div><div class="analytics-activity-copy"><strong>{{ $registration->full_name }}</strong><span>{{ $registration->event?->title ?? 'Event unavailable' }} · {{ ucfirst(str_replace('_', ' ', $registration->status)) }}</span></div><span class="analytics-activity-time">{{ $registration->created_at?->diffForHumans() }}</span></div>@endforeach
            </div>@else<div class="analytics-empty">No participant activity to display.</div>@endif
        </section>

        <div class="analytics-note">Report period: <strong>{{ $rangeLabel }}</strong>. Date filters use each registration's creation date; the check-in trend uses the actual check-in timestamp. The maximum selectable period is 90 days.</div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-print-analytics]')?.addEventListener('click', () => window.print());
    </script>
@endpush
