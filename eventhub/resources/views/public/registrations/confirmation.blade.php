@extends('public.layouts.app')

@section('title', __('messages.ticket_ready'))

@push('meta')
    <meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
    @php($ticketAvailable = $registration->status !== 'cancelled' && $registration->event->status !== 'cancelled')
    <section class="ticket-page">
        <div class="ticket-confetti ticket-confetti-one" aria-hidden="true">✳</div>
        <div class="ticket-confetti ticket-confetti-two" aria-hidden="true">✦</div>
        <div class="ticket-success-heading">
            <span class="ticket-success-icon">{{ $ticketAvailable ? '✓' : '!' }}</span>
            <div class="section-eyebrow">{{ $ticketAvailable ? __('messages.ticket_ready') : 'REGISTRATION UPDATE' }}</div>
            <h1>{{ $registration->status === 'cancelled' ? 'This registration is' : ($registration->event->status === 'cancelled' ? 'This event is' : 'Your seat is') }} <span>{{ $ticketAvailable ? 'reserved.' : 'cancelled.' }}</span></h1>
            @if ($registration->event->status === 'cancelled')
                <p>The organizer has cancelled this event. Please contact the organizer for further information about your registration.</p>
            @elseif ($registration->status === 'cancelled')
                <p>This registration was cancelled by the organizer. Please contact the event organizer if you believe this is a mistake.</p>
            @else
                <p>We're glad you're joining us. Keep this ticket code safe and bring it with you to the event.</p>
            @endif
            <p class="ticket-khmer" lang="km">សូមអរគុណសម្រាប់ការចុះឈ្មោះ។ យើងខ្ញុំរង់ចាំជួបអ្នកនៅថ្ងៃកម្មវិធី!</p>
        </div>
        <article class="digital-ticket">
            <div class="digital-ticket-top"><div class="ticket-brand"><span class="public-brand-mark">E</span><span>event<span class="public-brand-muted">hub</span></span></div><span class="ticket-status-pill {{ ! $ticketAvailable ? 'ticket-status-cancelled' : '' }}">{{ ! $ticketAvailable ? 'CANCELLED' : ($registration->status === 'checked_in' ? 'CHECKED IN' : 'CONFIRMED') }}</span></div>
            @if ($registration->event->banner_image_path)
                <div class="ticket-cover"><img src="{{ asset('storage/'.$registration->event->banner_image_path) }}" alt="{{ $registration->event->title }}"></div>
            @else
                <div class="ticket-cover ticket-cover-placeholder"><span>✳</span><small>YOUR EVENT EXPERIENCE</small></div>
            @endif
            <div class="digital-ticket-content">
                <div class="ticket-event-label">YOUR EVENT</div>
                <h2>{{ $registration->event->title }}</h2>
                <div class="ticket-details-grid">
                    <div><small>DATE</small><strong>{{ $registration->event->starts_at->format('D, d M Y') }}</strong></div>
                    <div><small>TIME</small><strong>{{ $registration->event->starts_at->format('g:i A') }}</strong></div>
                    <div><small>VENUE</small><strong>{{ $registration->event->venue }}</strong></div>
                    <div><small>ATTENDEE</small><strong>{{ $registration->full_name }}</strong></div>
                </div>
                <div class="p08-ticket-payment-summary"><div><small>TICKET PRICE</small><strong>@if((float)$registration->ticket_amount > 0){{ $registration->ticket_currency === 'KHR' ? '៛' : '$' }}{{ number_format((float)$registration->ticket_amount, $registration->ticket_currency === 'KHR' ? 0 : 2) }} {{ $registration->ticket_currency }}@else Free @endif</strong></div><div><small>PAYMENT STATUS</small><strong>{{ ucfirst(str_replace('_',' ',$registration->payment_status)) }}</strong></div></div>
                <div class="ticket-code-section"><div><small>UNIQUE TICKET CODE</small><strong id="ticket-code">{{ $registration->ticket_code }}</strong></div>@if ($ticketAvailable)<button type="button" class="ticket-copy-button" data-copy-ticket="{{ $registration->ticket_code }}">Copy code</button>@endif</div>
                @if ($ticketAvailable)
                    <div class="ticket-qr-row"><div class="ticket-qr-box"><div id="ticket-qr" data-ticket-qr data-qr-value="{{ $registration->ticket_code }}"><span class="ticket-qr-fallback">{{ $registration->ticket_code }}</span></div><span>SCAN AT EVENT CHECK-IN</span></div><p class="ticket-qr-note">Show this QR code at the registration desk. You can also use the unique ticket code if scanning is unavailable.</p></div>
                @endif
                <div class="ticket-bottom-note"><span>✦</span> Present this ticket code to the event organizer when you arrive.</div>
                <p class="ticket-email-note">A confirmation message is sent to <strong>{{ $registration->email }}</strong> when mail delivery is configured.</p>
            </div>
            <div class="ticket-perforation"><span></span><span></span></div>
        </article>
        <div class="ticket-actions"><button type="button" class="button-primary" data-print-ticket>Print ticket <span aria-hidden="true">↗</span></button><a href="{{ route('events.index') }}" class="button-secondary">Explore more events <span aria-hidden="true">→</span></a></div>
        <p class="ticket-help">Need help? Keep your ticket code for check-in. You can return to this page using the ticket link in your browser history.</p>
    </section>
@endsection

@if ($ticketAvailable)
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const target = document.querySelector('[data-ticket-qr]');
                if (target && window.QRCode) {
                    target.innerHTML = '';
                    new QRCode(target, { text: target.dataset.qrValue, width: 148, height: 148, colorDark: '#132238', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
                }
            });
        </script>
    @endpush
@endif
