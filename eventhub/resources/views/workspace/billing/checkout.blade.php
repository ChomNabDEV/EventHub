@extends('workspace.layouts.app')
@section('title', 'ABA PayWay checkout')
@section('heading', 'Complete subscription payment')
@section('content')
<style>
.payway-checkout{max-width:920px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:22px;align-items:start}
.payway-card{background:#fff;border:1px solid #e5ebf1;border-radius:18px;padding:24px;box-shadow:0 12px 32px rgba(21,42,67,.05)}
.payway-kicker{font-size:10px;font-weight:800;letter-spacing:1.3px;color:#159b87;text-transform:uppercase}
.payway-title{margin:8px 0 4px;font-size:25px;color:#15243a}.payway-muted{color:#7c8b9e;font-size:13px;line-height:1.7}
.payway-qr-wrap{display:flex;justify-content:center;padding:18px 0}.payway-qr{width:min(100%,300px);aspect-ratio:1;object-fit:contain;border-radius:14px;background:#fff;border:1px solid #e9eef3;padding:10px}
.payway-amount{font-size:29px;font-weight:850;color:#142b43;margin:8px 0}.payway-pill{display:inline-flex;padding:6px 10px;border-radius:99px;background:#fff4d7;color:#926300;font-size:11px;font-weight:800}
.payway-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}.payway-countdown{font-variant-numeric:tabular-nums;font-weight:800;color:#159b87}
.payway-detail{display:flex;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #edf1f5;font-size:12px}.payway-detail span{color:#8290a1}.payway-detail strong{text-align:right;color:#24364b;overflow-wrap:anywhere}
.payway-status{padding:12px 14px;border-radius:12px;background:#edf8f5;color:#176f61;font-size:12px;line-height:1.6;margin-top:14px}
html[data-theme="dark"] .payway-card{background:#172438;border-color:#34455c;box-shadow:none}html[data-theme="dark"] .payway-title,html[data-theme="dark"] .payway-amount,html[data-theme="dark"] .payway-detail strong{color:#e5eef8}html[data-theme="dark"] .payway-detail{border-color:#2d3e54}html[data-theme="dark"] .payway-qr{border-color:#dce4ed}
@media(max-width:760px){.payway-checkout{grid-template-columns:1fr}.payway-card{padding:19px}.payway-title{font-size:22px}}
</style>
<div class="p07-page-heading"><div><div class="p07-eyebrow">SECURE CHECKOUT · ABA KHQR</div><h1>Complete your subscription payment</h1><p>Scan the QR code with ABA Mobile or another supported KHQR banking app.</p></div></div>
<div class="payway-checkout">
    <section class="payway-card">
        <span class="payway-kicker">ABA PayWay · Dynamic KHQR</span>
        <h2 class="payway-title">{{ $payment->subscription?->plan?->name ?? 'Subscription plan' }}</h2>
        <p class="payway-muted">Your existing subscription remains active until this payment is verified.</p>
        <div class="payway-amount">{{ $payment->currency }} {{ number_format((float) $payment->amount, $payment->currency === 'KHR' ? 0 : 2) }}</div>
        <div class="payway-qr-wrap"><img class="payway-qr" src="{{ $qrImage }}" alt="ABA PayWay payment QR code"></div>
        <div class="payway-status" id="payway-status" aria-live="polite">Waiting for payment confirmation. This page checks ABA securely every few seconds.</div>
        <div class="payway-actions">
            @if($payment->gateway_deeplink)<a class="p07-button p07-button-primary" href="{{ $payment->gateway_deeplink }}">Open ABA Mobile</a>@endif
            <button class="p07-button p07-button-secondary" type="button" id="payway-check-now">I have paid · Check status</button>
            <a class="p07-button p07-button-secondary" href="{{ route('workspace.billing.index') }}">Back to billing</a>
        </div>
    </section>
    <aside class="payway-card">
        <span class="payway-kicker">Payment details</span>
        <div class="payway-detail"><span>Payment ID</span><strong>#{{ $payment->id }}</strong></div>
        <div class="payway-detail"><span>ABA transaction</span><strong>{{ $payment->gateway_transaction_id }}</strong></div>
        <div class="payway-detail"><span>Payment method</span><strong>ABA KHQR</strong></div>
        <div class="payway-detail"><span>QR expires in</span><strong class="payway-countdown" id="payway-countdown" data-expires="{{ $payment->gateway_expires_at?->toIso8601String() }}">--:--</strong></div>
        <p class="payway-muted" style="margin-top:16px">Do not close this page until EventHub confirms the payment. If the QR expires, return to Plans & billing and create a new payment.</p>
        @if($payment->gateway_checkout_url)<p><a class="p07-link" href="{{ $payment->gateway_checkout_url }}" target="_blank" rel="noopener">Open hosted QR checkout</a></p>@endif
    </aside>
</div>
<script>
(() => {
    const statusUrl = @json(route('workspace.billing.payments.check', $payment));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const statusEl = document.getElementById('payway-status');
    const checkButton = document.getElementById('payway-check-now');
    const countdownEl = document.getElementById('payway-countdown');
    let checking = false;
    let terminal = {{ in_array($payment->status, ['paid','failed','expired','rejected'], true) ? 'true' : 'false' }};

    const checkStatus = async () => {
        if (checking || terminal) return;
        checking = true;
        if (checkButton) checkButton.disabled = true;
        try {
            const response = await fetch(statusUrl, {
                method: 'POST',
                headers: {'Accept':'application/json','X-CSRF-TOKEN':csrf,'Content-Type':'application/json'},
                body: '{}',
                credentials: 'same-origin'
            });
            const data = await response.json();
            if (data.status === 'paid') {
                terminal = true;
                statusEl.textContent = 'Payment confirmed! Your subscription is now active. Redirecting to billing…';
                statusEl.style.background = '#e8f8f0';
                statusEl.style.color = '#176f49';
                setTimeout(() => window.location.href = @json(route('workspace.billing.index')), 1800);
            } else if (['expired','failed','rejected'].includes(data.status)) {
                terminal = true;
                statusEl.textContent = data.message || 'This payment is no longer active. Return to billing to try again.';
            } else {
                statusEl.textContent = data.message || 'Payment is still waiting for confirmation.';
            }
        } catch (_) {
            statusEl.textContent = 'We could not reach the payment status service. Your payment is still pending; try again shortly.';
        } finally {
            checking = false;
            if (checkButton) checkButton.disabled = terminal;
        }
    };

    checkButton?.addEventListener('click', checkStatus);
    const expires = countdownEl?.dataset.expires ? new Date(countdownEl.dataset.expires).getTime() : 0;
    const updateCountdown = () => {
        if (!countdownEl || !expires) return;
        const seconds = Math.max(0, Math.floor((expires - Date.now()) / 1000));
        countdownEl.textContent = `${String(Math.floor(seconds / 60)).padStart(2,'0')}:${String(seconds % 60).padStart(2,'0')}`;
        if (seconds === 0 && !terminal) statusEl.textContent = 'The QR lifetime has ended. We are checking the final payment status with ABA.';
    };
    updateCountdown();
    setInterval(updateCountdown, 1000);
    checkStatus();
    const poll = setInterval(() => { if (terminal) clearInterval(poll); else checkStatus(); }, 8000);
})();
</script>
@endsection
