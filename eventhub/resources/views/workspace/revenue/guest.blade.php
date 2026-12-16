@extends('workspace.layouts.app')
@section('title','Guest financial record')
@section('heading','Guest financial record')
@section('content')
@php($currency=$guest->ticket_currency ?: 'USD')
<div class="p07-page-heading"><div><div class="p07-eyebrow">GUEST ACCOUNT</div><h1>{{ $guest->full_name }}</h1><p>{{ $guest->email }} · {{ $guest->event->title }} · Ticket {{ $guest->ticket_code }}</p></div><a class="p07-button p07-button-secondary" href="{{ route('workspace.revenue.index') }}">← Back to event income</a></div>
<div class="p08-guest-summary">
<div><span>Ticket price</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format((float)$guest->ticket_amount,$currency==='KHR'?0:2) }}</strong></div>
<div><span>Gross collected</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($gross,$currency==='KHR'?0:2) }}</strong></div>
<div><span>Refunded</span><strong class="p08-negative">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($refunded,$currency==='KHR'?0:2) }}</strong></div>
<div><span>Net received</span><strong class="p08-positive">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($net,$currency==='KHR'?0:2) }}</strong></div>
<div><span>Uncollected ticket balance</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($outstanding,$currency==='KHR'?0:2) }}</strong></div>
<div><span>Overpayment / refund due</span><strong class="{{ $overpaid>0?'p08-negative':'' }}">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($overpaid,$currency==='KHR'?0:2) }}</strong></div>
</div>
@if($overpaid>0)<div class="p08-guest-info p08-overpayment-note"><strong>Overpayment detected.</strong> This guest has paid more than the recorded ticket price. Check the transaction history and use the refund action to record any amount returned to the guest.</div>@endif
<div class="p08-section-heading"><div><span class="p07-eyebrow">TRANSACTION HISTORY</span><h2>Payments and refunds</h2><p>Every successful collection and processed refund is retained in this guest's ledger.</p></div></div>
<div class="p07-panel p08-ledger-list">
@forelse($guest->payments->sortByDesc('created_at') as $payment)
<div class="p08-guest-payment-row"><div class="p08-ledger-icon {{ $payment->status==='paid'?'is-paid':'' }}">{{ $payment->status==='paid'?'✓':'◷' }}</div><div class="p08-ledger-main"><strong>{{ strtoupper(str_replace('_',' ',$payment->method)) }} · {{ ucfirst($payment->status) }}</strong><small>{{ $payment->paid_at?->format('d M Y, g:i A') ?: $payment->created_at->format('d M Y, g:i A') }} · {{ $payment->reference ?: $payment->gateway_transaction_id ?: 'No reference' }}</small>@foreach($payment->refunds as $refund)<small class="p08-refund-line">Refund {{ $refund->status }}: {{ $currency==='KHR'?'៛':'$' }}{{ number_format((float)$refund->amount,$currency==='KHR'?0:2) }} · {{ $refund->reason }}</small>@endforeach</div><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format((float)$payment->amount,$currency==='KHR'?0:2) }}</strong></div>
@empty<div class="p08-empty-ledger">No payment transactions recorded. This guest has not made a successful payment.</div>@endforelse
</div>
@if(in_array($currentOrganizationRole,['owner','admin','manager'],true))
<div class="p08-entry-grid p08-guest-action-grid">
@if($outstanding > 0 && $guest->status !== 'cancelled' && $guest->payment_status !== 'refunded')
<section class="p07-panel p08-entry-card"><h3>＋ Record guest payment</h3><p>Record cash, bank transfer or another payment received outside ABA KHQR.</p><form method="POST" action="{{ route('workspace.revenue.guests.payments.store',$guest->id) }}" class="p08-entry-form">@csrf<label>Amount (remaining {{ $currency==='KHR'?'៛':'$' }}{{ number_format($outstanding,$currency==='KHR'?0:2) }})<input type="number" name="amount" min="0.01" max="{{ $outstanding }}" step="0.01" required></label><label>Method<select name="method"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="other">Other</option></select></label><label>Reference<input name="reference" maxlength="120"></label><label>Note<textarea name="note" rows="2" maxlength="1000"></textarea></label><button class="p07-button p07-button-primary">Save payment</button></form></section>
@endif
<section class="p07-panel p08-entry-card"><h3>↩ Record a refund</h3><p>Only record a refund here after the money has actually been returned to the guest.</p>
@php($refundablePayments=$guest->payments->where('status','paid'))
@forelse($refundablePayments as $payment)
@php($alreadyRefunded=(float)$payment->refunds->where('status','processed')->sum('amount'))
@php($remainingRefund=max(0,(float)$payment->amount-$alreadyRefunded))
@if($remainingRefund > 0)
<form method="POST" action="{{ route('workspace.revenue.payments.refunds.store',$payment->id) }}" class="p08-entry-form p08-refund-form">@csrf<strong>Payment #{{ $payment->id }} · {{ $currency==='KHR'?'៛':'$' }}{{ number_format($remainingRefund,$currency==='KHR'?0:2) }} refundable</strong><label>Refund amount<input type="number" name="amount" min="0.01" max="{{ $remainingRefund }}" step="0.01" required></label><label>Reason<input name="reason" maxlength="255" required></label><label>Refund reference<input name="reference" maxlength="120"></label><button class="p07-button p07-button-secondary">Record completed refund</button></form>
@endif
@empty<p class="p07-muted">No successful payments are available to refund.</p>@endforelse
</section>
</div>
@endif
<div class="p08-guest-info"><strong>Important:</strong> A refund entry is an accounting record only. ABA refunds must be completed separately through the merchant/bank process before recording them here. EventHub does not trigger an ABA refund.</div>
@endsection
