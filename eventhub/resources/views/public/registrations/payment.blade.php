@extends('public.layouts.app')

@section('title', 'Complete ticket payment')

@push('meta')
    <meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
<section class="p08-payment-page">
    <div class="p08-payment-shell">
        <div class="p08-payment-heading">
            <span class="p08-kicker">EVENTHUB SECURE CHECKOUT</span>
            <h1>Complete your <span>ticket payment.</span></h1>
            <p>Your seat is temporarily reserved. Scan the KHQR using a supported banking app, then keep this page open while EventHub verifies the transaction.</p>
        </div>
        <div class="p08-payment-grid">
            <article class="p08-payment-card">
                <div class="p08-payment-card-head"><span class="p08-aba-mark">ABA</span><div><strong>ABA PAYWAY · KHQR</strong><small>Secure dynamic QR payment</small></div><span class="p08-live-dot"></span></div>
                @if($qrImage && !$isExpired)
                    <div class="p08-qr-frame"><img src="{{ $qrImage }}" alt="ABA KHQR payment code"></div>
                    <p class="p08-scan-hint">Open your banking app and scan this QR code.</p>
                @elseif($isExpired)
                    <div class="p08-qr-expired"><span>◷</span><strong>QR code expired</strong><p>Generate a new payment code to continue. Your payment will still be checked before a seat is released.</p></div>
                @else
                    <div class="p08-qr-expired"><span>⌁</span><strong>QR code unavailable</strong><p>We could not load an active QR code. You can retry below.</p></div>
                @endif
                @if($payment?->gateway_deeplink && !$isExpired)
                    <a class="p08-bank-button" href="{{ $payment->gateway_deeplink }}">Open supported banking app ↗</a>
                @endif
                @if($canRetry)
                    <form method="POST" action="{{ route('event-tickets.payment.retry',$registration->ticket_code) }}">@csrf<button class="p08-retry-button" type="submit">Generate a new payment QR</button></form>
                @endif
                @if($payment && $payment->status === 'pending' && !$isExpired)
                    <div class="p08-payment-poll" data-p08-payment-check data-url="{{ route('event-tickets.payment.check',$registration->ticket_code) }}"><span class="p08-spinner"></span><span data-p08-status>Checking payment status automatically…</span></div>
                @endif
                <div class="p08-payment-security">Your payment is confirmed only after a server-to-server status check with ABA PayWay.</div>
            </article>
            <aside class="p08-order-card">
                <span class="p08-kicker">ORDER SUMMARY</span>
                <h2>{{ $registration->event->title }}</h2>
                <div class="p08-order-row"><span>Guest</span><strong>{{ $registration->full_name }}</strong></div>
                <div class="p08-order-row"><span>Email</span><strong>{{ $registration->email }}</strong></div>
                <div class="p08-order-row"><span>Ticket code</span><strong>{{ $registration->ticket_code }}</strong></div>
                <div class="p08-order-total"><span>Amount due</span><strong>{{ $registration->ticket_currency === 'KHR' ? '៛' : '$' }}{{ number_format((float)($payment?->amount ?? $registration->ticket_amount), $registration->ticket_currency === 'KHR' ? 0 : 2) }} <small>{{ $registration->ticket_currency }}</small></strong></div>
                <div class="p08-order-note">Registration payments are collected for this event. They are separate from the organizer's EventHub subscription.</div>
                <a class="p08-back-link" href="{{ route('events.show',$registration->event->slug) }}">← Back to event details</a>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
@if($payment && $payment->status === 'pending' && !$isExpired)
<script>
(() => {
    const panel = document.querySelector('[data-p08-payment-check]');
    if (!panel) return;
    const statusText = panel.querySelector('[data-p08-status]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let busy = false;
    let attempts = 0;
    const poll = async () => {
        if (busy || attempts >= 180) return;
        busy = true;
        attempts += 1;
        try {
            const response = await fetch(panel.dataset.url, {
                method: 'POST',
                headers: {'Accept':'application/json','X-CSRF-TOKEN':token,'Content-Type':'application/json'},
                body: '{}',
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (result.redirect) {
                statusText.textContent = 'Payment confirmed. Opening your ticket…';
                window.location.assign(result.redirect);
                return;
            }
            statusText.textContent = result.message || 'Waiting for payment confirmation…';
            if (result.status === 'expired') {
                window.location.reload();
                return;
            }
        } catch (error) {
            statusText.textContent = 'Connection interrupted. EventHub will keep checking…';
        } finally {
            busy = false;
        }
    };
    poll();
    window.setInterval(poll, 5000);
})();
</script>
@endif
@endpush
