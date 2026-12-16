@extends('admin.layouts.app')

@section('title', __('messages.participants'))
@section('breadcrumb', __('messages.participants'))

@section('content')
    <div class="page-heading">
        <span class="eyebrow">CUSTOMER RELATIONSHIPS</span>
        <h1>{{ __('messages.participants') }}</h1>
        <p>{{ __('messages.manage_contacts') }}</p>
    </div>

    <div class="stats-grid stats-grid-3">
        <article class="stat-card stat-teal"><div class="stat-top">Total contacts <span class="stat-icon">◎</span></div><div class="stat-value">{{ number_format($stats['contacts']) }}</div><div class="stat-foot">Unique participant profiles</div></article>
        <article class="stat-card stat-purple"><div class="stat-top">Returning participants <span class="stat-icon">↻</span></div><div class="stat-value">{{ number_format($stats['returning']) }}</div><div class="stat-foot">Registered for more than one event</div></article>
        <article class="stat-card stat-blue"><div class="stat-top">Active registrations <span class="stat-icon">✓</span></div><div class="stat-value">{{ number_format($stats['registrations']) }}</div><div class="stat-foot">Registered or checked in</div></article>
    </div>

    <section class="panel crm-panel">
        <div class="panel-heading crm-heading"><div><h2>Participant directory</h2><p>Search contacts and open a profile to view their event history.</p></div>
            <form method="GET" action="{{ route('admin.participants.index') }}" class="crm-search"><input type="search" name="search" value="{{ $search }}" placeholder="Search name, email, phone..." aria-label="Search participants"><button class="button button-primary" type="submit">Search</button>@if($search)<a class="button button-secondary" href="{{ route('admin.participants.index') }}">Clear</a>@endif</form>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Participant</th><th>Contact</th><th>Events</th><th>Last registered</th><th></th></tr></thead>
                <tbody>
                    @forelse($participants as $participant)
                        <tr>
                            <td><div class="crm-person"><span class="crm-avatar">{{ mb_strtoupper(mb_substr($participant->full_name, 0, 1)) }}</span><div><strong>{{ $participant->full_name }}</strong><span class="table-subtext">Participant #{{ $participant->id }}</span></div></div></td>
                            <td><strong class="table-primary-text">{{ $participant->email }}</strong><span class="table-subtext">{{ $participant->phone ?: 'No phone number' }}</span></td>
                            <td><span class="crm-count">{{ number_format($participant->total_registrations_count) }}</span><span class="table-subtext">{{ $participant->active_registrations_count }} active</span></td>
                            <td>{{ $participant->last_registered_at?->format('d M Y, g:i A') ?: '—' }}</td>
                            <td class="align-right"><a href="{{ route('admin.participants.show', $participant) }}" class="button button-secondary button-small">View profile ↗</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">◎</div><strong>{{ __('messages.no_contacts') }}</strong><p>Participant profiles are created automatically when guests register for events.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($participants->hasPages())<div class="pagination-wrap">{{ $participants->links() }}</div>@endif
    </section>
@endsection
