@extends('admin.layouts.app')

@section('title', 'Registrations')
@section('breadcrumb', 'Registrations')

@section('content')
    <div class="page-heading heading-with-action">
        <div>
            <span class="eyebrow">ATTENDEES · TICKETS · EVENT OPERATIONS</span>
            <h1>Registration management</h1>
            <p>Find attendees, verify tickets, and keep your event check-in moving.</p>
        </div>
        <a href="{{ route('admin.registrations.export', request()->query()) }}" class="button button-primary"><span>↓</span> Export CSV</a>
    </div>

    <section class="stats-grid operations-stats">
        <article class="stat-card stat-purple"><div class="stat-top"><span>Total registrations</span><span class="stat-icon">♧</span></div><div class="stat-value">{{ number_format($stats['total']) }}</div><div class="stat-foot"><span class="stat-dot"></span> All records for selected event scope</div></article>
        <article class="stat-card stat-teal"><div class="stat-top"><span>Awaiting arrival</span><span class="stat-icon">◷</span></div><div class="stat-value">{{ number_format($stats['registered']) }}</div><div class="stat-foot"><span class="stat-dot"></span> Registered, not checked in</div></article>
        <article class="stat-card stat-blue"><div class="stat-top"><span>Checked in</span><span class="stat-icon">✓</span></div><div class="stat-value">{{ number_format($stats['checked_in']) }}</div><div class="stat-foot"><span class="stat-dot"></span> Successfully arrived</div></article>
        <article class="stat-card stat-orange"><div class="stat-top"><span>Cancelled</span><span class="stat-icon">×</span></div><div class="stat-value">{{ number_format($stats['cancelled']) }}</div><div class="stat-foot"><span class="stat-dot"></span> Seats released</div></article>
    </section>

    <section class="operations-grid">
        <div class="panel scanner-panel">
            <div class="panel-heading">
                <div><h2>Fast check-in</h2><p>Scan a ticket QR code or enter its code manually.</p></div>
                <span class="scanner-live-badge"><i></i> CHECK-IN DESK</span>
            </div>

            <div class="scanner-event-select field-group">
                <label for="scanner-event-id">Event scope <span class="required-mark">*</span></label>
                <select id="scanner-event-id" data-scanner-event>
                    <option value="">All events</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected((string) $filters['event_id'] === (string) $event->id)>{{ $event->title }}</option>
                    @endforeach
                </select>
                <small>Select an event to prevent a ticket from another event being accepted at this check-in desk.</small>
            </div>

            <div class="scanner-camera-wrap">
                <div id="qr-reader" class="qr-reader" aria-label="QR code camera scanner"></div>
                <div class="scanner-camera-placeholder" data-scanner-placeholder>
                    <span class="scanner-camera-icon">▦</span>
                    <strong>Camera scanner is ready</strong>
                    <p>Start the camera and point it at the attendee's EventHub ticket.</p>
                </div>
            </div>
            <div class="scanner-controls">
                <button type="button" class="button button-primary" data-start-scanner>Start camera scanner</button>
                <button type="button" class="button button-secondary" data-stop-scanner disabled>Stop camera</button>
            </div>
            <div class="scanner-result" data-scanner-result role="status" aria-live="polite">Waiting for a ticket to scan.</div>

            <div class="scanner-divider"><span>OR CHECK IN MANUALLY</span></div>
            <form method="POST" action="{{ route('admin.registrations.check-in') }}" class="manual-checkin-form" data-manual-checkin>
                @csrf
                <label class="sr-only" for="manual-ticket-code">Ticket code</label>
                <input id="manual-ticket-code" type="text" name="ticket_code" placeholder="Enter ticket code, e.g. EH-XXXXXXXXXXXXXX" autocomplete="off" maxlength="40" required>
                <input type="hidden" name="event_id" value="{{ $filters['event_id'] }}" data-manual-event>
                <button type="submit" class="button button-primary">Verify & check in</button>
            </form>
            <p class="scanner-security-note">Ticket codes are verified on the server. Each attendee can only be checked in once.</p>
        </div>

        <div class="panel operations-guide">
            <div class="panel-heading"><div><h2>Event-day workflow</h2><p>Keep your registration desk organized.</p></div><span class="guide-icon">✦</span></div>
            <div class="guide-step"><span>01</span><div><strong>Choose an event</strong><p>Select the event taking place at this check-in desk.</p></div></div>
            <div class="guide-step"><span>02</span><div><strong>Scan the attendee ticket</strong><p>Use the QR scanner, or type the unique ticket code.</p></div></div>
            <div class="guide-step"><span>03</span><div><strong>Confirm attendee status</strong><p>A green result confirms check-in. Already-used or cancelled tickets are rejected.</p></div></div>
            <div class="guide-tip"><strong>Camera permission</strong><p>Camera access works on localhost or a secure HTTPS connection. Allow camera access when your browser asks.</p></div>
            <a href="{{ route('admin.events.index') }}" class="text-link">Manage events <span>→</span></a>
        </div>
    </section>

    <section class="panel registrations-panel">
        <div class="panel-heading registrations-panel-heading">
            <div><h2>Attendee directory</h2><p>Search, filter, and review every registration.</p></div>
            <span class="results-count">{{ number_format($registrations->total()) }} records</span>
        </div>
        <form method="GET" action="{{ route('admin.registrations.index') }}" class="filter-bar registrations-filter-bar">
            <div class="search-field"><span>⌕</span><input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search name, email or ticket code..."></div>
            <select name="event_id" class="filter-select" aria-label="Filter by event">
                <option value="">All events</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected((string) $filters['event_id'] === (string) $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
            <select name="status" class="filter-select" aria-label="Filter by registration status">
                <option value="">All statuses</option>
                <option value="registered" @selected($filters['status'] === 'registered')>Registered</option>
                <option value="checked_in" @selected($filters['status'] === 'checked_in')>Checked in</option>
                <option value="cancelled" @selected($filters['status'] === 'cancelled')>Cancelled</option>
            </select>
            <button type="submit" class="button button-secondary">Apply filters</button>
            @if ($filters['search'] !== '' || $filters['event_id'] || $filters['status'] !== '')
                <a href="{{ route('admin.registrations.index') }}" class="clear-filters">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="data-table registrations-table">
                <thead><tr><th>Attendee</th><th>Event</th><th>Ticket code</th><th>Registered</th><th>Status</th><th class="align-right">Action</th></tr></thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td><div class="attendee-cell"><span class="attendee-avatar">{{ mb_substr($registration->full_name, 0, 1) }}</span><div><strong>{{ $registration->full_name }}</strong><span class="table-subtext">{{ $registration->email }}</span>@if ($registration->phone)<span class="table-subtext">{{ $registration->phone }}</span>@endif</div></div></td>
                            <td><strong class="table-primary-text">{{ $registration->event?->title ?? 'Event unavailable' }}</strong><span class="table-subtext">{{ $registration->event?->starts_at?->format('d M Y · g:i A') ?? '—' }}</span></td>
                            <td><code class="ticket-code-pill">{{ $registration->ticket_code }}</code></td>
                            <td>{{ $registration->created_at->format('d M Y') }}</td>
                            <td><span class="status-badge status-{{ $registration->status }}">{{ str_replace('_', ' ', ucfirst($registration->status)) }}</span>@if ($registration->checked_in_at)<span class="table-subtext">{{ $registration->checked_in_at->format('g:i A') }}</span>@endif</td>
                            <td class="align-right">
                                @if ($registration->status === 'registered')
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('admin.registrations.check-in') }}" data-manual-checkin>@csrf<input type="hidden" name="ticket_code" value="{{ $registration->ticket_code }}"><input type="hidden" name="event_id" value="{{ $registration->event_id }}"><button type="submit" class="table-action">Check in</button></form>
                                        <form method="POST" action="{{ route('admin.registrations.cancel', $registration) }}" data-confirm="Cancel this registration? The seat will become available again.">@csrf @method('PATCH')<button type="submit" class="table-action table-action-danger">Cancel</button></form>
                                    </div>
                                @elseif ($registration->status === 'checked_in')
                                    <span class="checked-in-label">✓ Arrived</span>
                                @else
                                    <span class="muted-action-label">No action</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="table-empty"><strong>No registrations found</strong><span>Try another search or select a different event.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $registrations->links() }}</div>
    </section>
@endsection
