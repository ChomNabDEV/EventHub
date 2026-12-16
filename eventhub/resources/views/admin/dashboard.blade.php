@extends('admin.layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
    <div class="page-heading heading-with-action">
        <div>
            <span class="eyebrow">YOUR EVENT BUSINESS, AT A GLANCE</span>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }} <span class="heading-wave">✦</span></h1>
            <p>Here is what is happening across your events today.</p>
        </div>
        <a href="{{ route('admin.events.create') }}" class="button button-primary"><span>＋</span> Create event</a>
    </div>

    <section class="stats-grid">
        <article class="stat-card stat-purple">
            <div class="stat-top"><span>Total events</span><span class="stat-icon">▣</span></div>
            <div class="stat-value">{{ number_format($stats['events']) }}</div>
            <div class="stat-foot"><span class="stat-dot"></span> All events in your workspace</div>
        </article>
        <article class="stat-card stat-teal">
            <div class="stat-top"><span>Published events</span><span class="stat-icon">◈</span></div>
            <div class="stat-value">{{ number_format($stats['published']) }}</div>
            <div class="stat-foot"><span class="stat-dot"></span> Visible to the public</div>
        </article>
        <article class="stat-card stat-blue">
            <div class="stat-top"><span>Registrations</span><span class="stat-icon">♧</span></div>
            <div class="stat-value">{{ number_format($stats['registrations']) }}</div>
            <div class="stat-foot"><span class="stat-dot"></span> Active participant bookings</div>
        </article>
        <article class="stat-card stat-orange">
            <div class="stat-top"><span>Checked in</span><span class="stat-icon">✓</span></div>
            <div class="stat-value">{{ number_format($stats['checked_in']) }}</div>
            <div class="stat-foot"><span class="stat-dot"></span> Participants arrived</div>
        </article>
    </section>

    <section class="dashboard-grid">
        <div class="panel panel-main">
            <div class="panel-heading">
                <div><h2>Upcoming events</h2><p>Your next published experiences.</p></div>
                <a href="{{ route('admin.events.index') }}" class="text-link">View all <span>→</span></a>
            </div>
            @forelse ($upcomingEvents as $event)
                <div class="upcoming-row">
                    <div class="date-tile"><strong>{{ $event->starts_at->format('d') }}</strong><span>{{ $event->starts_at->format('M') }}</span></div>
                    <div class="upcoming-info"><strong>{{ $event->title }}</strong><span>{{ $event->venue }} · {{ $event->starts_at->format('g:i A') }}</span></div>
                    <div class="upcoming-seats"><strong>{{ number_format($event->active_registrations_count) }} <small>/ {{ number_format($event->capacity) }}</small></strong><span>registered</span></div>
                </div>
            @empty
                <div class="empty-state compact-empty"><div class="empty-icon">✦</div><strong>No upcoming events yet</strong><p>Create your first event and publish it to get started.</p><a href="{{ route('admin.events.create') }}" class="button button-secondary button-small">Create your first event</a></div>
            @endforelse
        </div>

        <div class="panel panel-side">
            <div class="panel-heading"><div><h2>Recent activity</h2><p>Latest participant registrations.</p></div></div>
            @forelse ($recentRegistrations as $registration)
                <div class="activity-row">
                    <div class="activity-avatar">{{ mb_substr($registration->full_name, 0, 1) }}</div>
                    <div class="activity-info"><strong>{{ $registration->full_name }}</strong><span>{{ $registration->event?->title ?? 'Event unavailable' }}</span></div>
                    <div class="activity-time">{{ $registration->created_at->diffForHumans(null, true) }}</div>
                </div>
            @empty
                <div class="empty-state compact-empty"><div class="empty-icon">♧</div><strong>No registrations yet</strong><p>Participant activity will appear here.</p></div>
            @endforelse
        </div>
    </section>

    <section class="panel recent-events-panel">
        <div class="panel-heading"><div><h2>Recently created</h2><p>A quick look at your latest event setup.</p></div><a href="{{ route('admin.events.index') }}" class="text-link">Manage events <span>→</span></a></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Registrations</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($recentEvents as $event)
                        <tr>
                            <td><div class="table-event"><span class="event-mini-icon">✦</span><strong>{{ $event->title }}</strong></div></td>
                            <td>{{ $event->starts_at->format('d M Y') }}</td>
                            <td>{{ $event->venue }}</td>
                            <td><strong>{{ number_format($event->registrations_count) }}</strong></td>
                            <td><span class="status-badge status-{{ $event->status }}">{{ ucfirst($event->status) }}</span></td>
                            <td><a href="{{ route('admin.events.edit', $event) }}" class="table-action">Edit ↗</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="table-empty">Your created events will appear here.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
