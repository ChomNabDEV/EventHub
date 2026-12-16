@extends('platform.layouts.app')
@section('title', 'Payment review')
@section('heading', 'Payment review')
@section('content')
<div class="p07-page-heading"><div><div class="p07-eyebrow">PLATFORM FINANCE</div><h1>Payment review</h1><p>Review manual transfers and monitor ABA PayWay subscription transactions.</p></div></div>
<div class="p07-note"><strong>Gateway verification is automatic</strong><p>ABA PayWay payments are activated only after the server verifies the transaction through ABA's Check Transaction API. Manual approval controls are available only for manual bank-transfer records.</p></div>
<form method="GET" class="p07-filters"><select name="status"><option value="">All payment statuses</option>@foreach(['pending','paid','rejected','failed','expired'] as $item)<option value="{{ $item }}" @selected($status===$item)>{{ ucfirst($item) }}</option>@endforeach</select><button class="p07-button p07-button-secondary">Filter</button><a class="p07-link" href="{{ route('platform.payments.index') }}">Reset</a></form>
<div class="p07-panel"><div class="p07-table-wrap"><table class="p07-table"><thead><tr><th>Organization</th><th>Requested plan</th><th>Amount</th><th>Method / reference</th><th>Submitted</th><th>Status</th><th>Review / gateway</th></tr></thead><tbody>
@forelse($payments as $payment)
<tr>
    <td><strong>{{ $payment->organization?->name }}</strong></td>
    <td>{{ $payment->subscription?->plan?->name ?? '—' }}</td>
    <td>{{ $payment->currency }} {{ number_format((float)$payment->amount, $payment->currency === 'KHR' ? 0 : 2) }}</td>
    <td>{{ $payment->method === 'aba_payway_khqr' ? 'ABA KHQR' : 'Manual transfer' }}<small class="p07-gateway-ref">{{ $payment->gateway_transaction_id ?: ($payment->reference ?: 'Not provided') }}</small></td>
    <td>{{ $payment->created_at->format('d M Y H:i') }}</td>
    <td><span class="p07-status p07-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
    <td>
        @if($payment->method === 'aba_payway_khqr')
            @if($payment->gateway_apv)<small>APV: {{ $payment->gateway_apv }}<br>{{ $payment->gateway_payment_type }}<br>Verified {{ $payment->gateway_verified_at?->format('d M Y H:i') }}</small>@else<small>Managed by ABA verification</small>@endif
        @elseif($payment->status==='pending')
            <div class="p07-review-actions"><form method="POST" action="{{ route('platform.payments.approve',$payment) }}" onsubmit="return confirm('Confirm that you independently verified this bank transfer?')">@csrf @method('PATCH')<button class="p07-button p07-button-primary p07-button-small">Approve</button></form><form method="POST" action="{{ route('platform.payments.reject',$payment) }}" onsubmit="return confirm('Reject this manual transfer request?')">@csrf @method('PATCH')<button class="p07-button p07-button-danger p07-button-small">Reject</button></form></div>
        @else
            <small>{{ $payment->recorder?->name ?? '—' }} {{ $payment->admin_note }}</small>
        @endif
    </td>
</tr>
@empty<tr><td colspan="7" class="p07-muted">No payment requests found.</td></tr>@endforelse
</tbody></table></div><div class="p07-pagination">{{ $payments->links() }}</div></div>
@endsection
