@extends('admin.layouts.app')

@section('title', $participant->full_name)
@section('breadcrumb', 'Participant profile')

@section('content')
    <div class="page-heading heading-with-action">
        <div><span class="eyebrow">CUSTOMER PROFILE · #{{ $participant->id }}</span><h1>{{ $participant->full_name }}</h1><p>{{ $participant->email }} · {{ $participant->phone ?: 'No phone number' }}</p></div>
        <a href="{{ route('admin.participants.index') }}" class="button button-secondary">← Back to participants</a>
    </div>

    <div class="crm-profile-grid">
        <section class="panel form-panel">
            <div class="panel-heading"><div><h2>Contact profile</h2><p>Update contact details and private organizer notes.</p></div></div>
            <form method="POST" action="{{ route('admin.participants.update', $participant) }}" class="crm-profile-form">
                @csrf @method('PUT')
                <div class="field-group"><label for="full_name">Full name</label><input id="full_name" name="full_name" value="{{ old('full_name', $participant->full_name) }}" required maxlength="150"></div>
                <div class="field-group"><label for="email">Email address</label><input id="email" type="email" value="{{ $participant->email }}" disabled><small>Email is the unique contact identifier and cannot be changed from this profile.</small></div>
                <div class="field-group"><label for="phone">Phone number</label><input id="phone" name="phone" value="{{ old('phone', $participant->phone) }}" maxlength="30"></div>
                <div class="field-group"><label for="notes">Private organizer notes</label><textarea id="notes" name="notes" rows="5" maxlength="3000" placeholder="Internal notes about this participant...">{{ old('notes', $participant->notes) }}</textarea><small>These notes are visible only to administrators.</small></div>
                <button class="button button-primary" type="submit">{{ __('messages.save_changes') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.participants.resend-confirmation', $participant) }}" class="crm-resend-form" data-confirm="Send the latest active event ticket to this participant's email?">
                @csrf<button type="submit" class="button button-secondary button-wide">✉ Resend latest ticket email</button>
            </form>
        </section>

        <section class="panel crm-history-panel">
            <div class="panel-heading"><div><h2>{{ __('messages.history') }}</h2><p>{{ $participant->registrations->count() }} registration records across all events.</p></div></div>
            <div class="crm-history-list">
                @forelse($participant->registrations as $registration)
                    <article class="crm-history-item">
                        <div class="crm-history-date"><strong>{{ $registration->created_at->format('d') }}</strong><span>{{ $registration->created_at->format('M Y') }}</span></div>
                        <div class="crm-history-copy"><strong>{{ $registration->event?->title ?: 'Event no longer available' }}</strong><span>{{ $registration->event?->starts_at?->format('D, d M Y · g:i A') ?: '—' }}</span><small>{{ $registration->ticket_code }}</small></div>
                        <span class="status-badge status-{{ $registration->status }}">{{ str_replace('_', ' ', ucfirst($registration->status)) }}</span>
                    </article>
                @empty
                    <div class="empty-state"><div class="empty-icon">↻</div><strong>No registration history</strong><p>This participant does not have any event registrations yet.</p></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
