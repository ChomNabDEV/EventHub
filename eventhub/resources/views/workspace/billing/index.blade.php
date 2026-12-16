@extends('workspace.layouts.app')
@section('title', 'Plans & billing')
@section('heading', 'Plans & billing')
@section('content')
<style>
.p07-payment-choice{display:grid;gap:8px;margin:12px 0}.p07-payment-choice label{display:flex;align-items:flex-start;gap:9px;padding:10px;border:1px solid #e2e9f0;border-radius:10px;background:#fbfcfe;color:#33445a;font-size:11px;line-height:1.5;cursor:pointer}.p07-payment-choice input{margin-top:2px;accent-color:#109985}.p07-payment-help{font-size:10px;color:#7c8b9e;line-height:1.6}.p07-gateway-ref{font-family:ui-monospace,monospace;font-size:10px;overflow-wrap:anywhere}.p07-continue{display:inline-flex;margin-top:8px;font-size:10px;font-weight:800;color:#0b9a84;text-decoration:none}
html[data-theme="dark"] .p07-payment-choice label{background:#101c2d;border-color:#34455c;color:#dce7f5}
</style>
<div class="p07-page-heading"><div><div class="p07-eyebrow">SUBSCRIPTION</div><h1>Plans & billing</h1><p>Choose the capacity your organization needs. Pay with ABA KHQR or submit a manual transfer.</p></div></div>
<div class="p07-billing-current"><div><span>YOUR CURRENT PLAN</span><strong>{{ $currentSubscription?->plan?->name ?? 'Free' }}</strong><small>Status: {{ ucfirst($currentSubscription?->status ?? 'not set') }} @if($currentSubscription?->ends_at) · Renews/expires {{ $currentSubscription->ends_at->format('d M Y') }} @endif</small></div><div><span>ORGANIZATION</span><strong>{{ $organization->name }}</strong><small>{{ $organization->events()->count() }} events · {{ $organization->users()->count() }} members</small></div></div>
<div class="p07-plan-grid">
@foreach($plans as $plan)
    <article class="p07-plan-card {{ $currentSubscription?->plan_id===$plan->id?'is-current':'' }}">
        <div class="p07-plan-top"><span>{{ $plan->name }}</span>@if($currentSubscription?->plan_id===$plan->id)<b>Current</b>@endif</div>
        <div class="p07-plan-price"><strong>{{ $plan->currency }} {{ number_format((float)$plan->price, $plan->currency === 'KHR' ? 0 : 2) }}</strong><small>/ {{ $plan->billing_interval }}</small></div>
        <p>{{ $plan->description }}</p>
        <ul><li>{{ $plan->max_events===null?'Unlimited':$plan->max_events }} events</li><li>{{ $plan->max_members===null?'Unlimited':$plan->max_members }} team members</li><li>Event registration management</li></ul>
        <form method="POST" action="{{ route('workspace.billing.request-plan') }}">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
            @if((float)$plan->price > 0)
                <div class="p07-payment-choice">
                    <label><input type="radio" name="payment_method" value="aba_payway_khqr" checked><span><strong>ABA PayWay KHQR</strong><br>Generate a dynamic payment QR and activate automatically after verification.</span></label>
                    <label><input type="radio" name="payment_method" value="manual_bank_transfer"><span><strong>Manual bank transfer</strong><br>Submit a transfer reference for platform review.</span></label>
                </div>
                <label class="p07-field">Transfer reference (manual option only)<input name="reference" maxlength="120" placeholder="Optional bank reference"></label>
            @endif
            <label class="p07-field">Note (optional)<input name="customer_note" maxlength="500" placeholder="Payment or upgrade note"></label>
            <button class="p07-button {{ $currentSubscription?->plan_id===$plan->id?'p07-button-secondary':'p07-button-primary' }}" @disabled($currentSubscription?->plan_id===$plan->id)>{{ (float)$plan->price<=0?'Switch to Free':($currentSubscription?->plan_id===$plan->id?'Current plan':'Continue to payment') }}</button>
        </form>
    </article>
@endforeach
</div>
<div class="p07-note"><strong>ABA PayWay subscription checkout</strong><p>Paid plans use a one-time ABA KHQR payment for the selected billing period. EventHub verifies the payment with ABA before activating the plan. This MVP does not automatically debit future renewals; an organizer must make a new payment for each renewal period. Local sandbox callbacks require a public HTTPS tunnel and an ABA-whitelisted callback URL.</p></div>
<div class="p07-panel"><div class="p07-panel-heading"><div><h2>Payment history</h2><p>Recent billing activity for {{ $organization->name }}</p></div></div><div class="p07-table-wrap"><table class="p07-table"><thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Method / reference</th><th>Status</th><th>Details</th></tr></thead><tbody>
@forelse($payments as $payment)
<tr>
    <td>{{ $payment->created_at->format('d M Y') }}</td>
    <td>{{ $payment->subscription?->plan?->name ?? '—' }}</td>
    <td>{{ $payment->currency }} {{ number_format((float)$payment->amount, $payment->currency === 'KHR' ? 0 : 2) }}</td>
    <td>{{ $payment->method === 'aba_payway_khqr' ? 'ABA KHQR' : 'Manual transfer' }}<small class="p07-gateway-ref">{{ $payment->gateway_transaction_id ?: ($payment->reference ?: '—') }}</small></td>
    <td><span class="p07-status p07-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
    <td>
        @if($payment->method === 'aba_payway_khqr' && $payment->status === 'pending' && $payment->gateway_qr_string)
            <a class="p07-continue" href="{{ route('workspace.billing.payments.show', $payment) }}">Continue checkout →</a>
        @elseif($payment->gateway_apv)
            <small>APV {{ $payment->gateway_apv }} · {{ $payment->gateway_payment_type }}</small>
        @else
            {{ $payment->admin_note ?: '—' }}
        @endif
    </td>
</tr>
@empty<tr><td colspan="6" class="p07-muted">No payment history yet.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
