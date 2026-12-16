@extends('workspace.layouts.app')
@section('title','Event income')
@section('heading','Event income')
@section('content')
<div class="p07-page-heading">
    <div><div class="p07-eyebrow">EVENT FINANCE</div><h1>Event income & financials</h1><p>See exactly what each guest paid, what was refunded, and how each event performed.</p></div>
    <a class="p07-button p07-button-secondary" href="{{ route('workspace.revenue.export',request()->query()) }}">↓ Export guest ledger CSV</a>
</div>
<div class="p08-finance-note"><strong>Keep event money separate from SaaS billing.</strong><p>This report covers guest ticket payments, refunds, other event income and recorded expenses. EventHub subscription payments are shown in Plans & billing. Results are operational estimates before merchant fees, tax and any organizer payouts.</p></div>
<form method="GET" action="{{ route('workspace.revenue.index') }}" class="p07-filters p08-revenue-filters">
    <label class="p07-filter-label">From<input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label>
    <label class="p07-filter-label">To<input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label>
    <label class="p07-filter-label">Event<select name="event_id"><option value="">All events</option>@foreach($eventOptions as $option)<option value="{{ $option->id }}" @selected((string)$filters['event_id']===(string)$option->id)>{{ $option->title }}</option>@endforeach</select></label>
    <button class="p07-button p07-button-primary" type="submit">Apply filters</button><a class="p07-link" href="{{ route('workspace.revenue.index') }}">Reset</a>
</form>
<div class="p08-currency-grid">
@foreach($currencyTotals as $currency=>$totals)
    <section class="p08-currency-panel">
        <div class="p08-currency-title"><span>{{ $currency==='USD'?'US Dollars':'Cambodian Riel' }}</span><b>{{ $currency }}</b></div>
        <div class="p08-result-number">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['event_result'],$currency==='KHR'?0:2) }}</div>
        <small>Estimated event result for selected period</small>
        <div class="p08-metric-grid">
            <div><span>Gross ticket receipts</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['gross'],$currency==='KHR'?0:2) }}</strong></div>
            <div><span>Refunds</span><strong class="p08-negative">− {{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['refunds'],$currency==='KHR'?0:2) }}</strong></div>
            <div><span>Other income</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['other_income'],$currency==='KHR'?0:2) }}</strong></div>
            <div><span>Expenses</span><strong class="p08-negative">− {{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['expenses'],$currency==='KHR'?0:2) }}</strong></div>
            <div><span>Paid guests</span><strong>{{ number_format($totals['paid_guests']) }}</strong></div>
            <div><span>Net ticket income / paid guest</span><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($totals['average_per_guest'],$currency==='KHR'?0:2) }}</strong></div>
        </div>
    </section>
@endforeach
</div>
<div class="p08-section-heading"><div><span class="p07-eyebrow">EVENT BREAKDOWN</span><h2>Financial result by event</h2></div><small>{{ $events->count() }} event(s)</small></div>
<div class="p07-panel p08-table-panel"><div class="p07-table-wrap"><table class="p07-table"><thead><tr><th>Event</th><th>Ticket receipts</th><th>Refunds</th><th>Other income</th><th>Expenses</th><th>Estimated result</th><th>Paid guests</th></tr></thead><tbody>
@forelse($events as $event)
@php($currency=$event->ticket_currency ?: 'USD')
@php($gross=(float)($event->gross_collected ?? 0))
@php($refunds=(float)($event->refunds_total ?? 0))
@php($other=(float)($event->additional_income_total ?? 0))
@php($expenses=(float)($event->expense_total ?? 0))
<tr><td><strong>{{ $event->title }}</strong><small>{{ $event->starts_at?->format('d M Y') }} · {{ $currency }}</small></td><td>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($gross,$currency==='KHR'?0:2) }}</td><td class="p08-negative">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($refunds,$currency==='KHR'?0:2) }}</td><td>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($other,$currency==='KHR'?0:2) }}</td><td>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($expenses,$currency==='KHR'?0:2) }}</td><td><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($gross-$refunds+$other-$expenses,$currency==='KHR'?0:2) }}</strong></td><td>{{ number_format($event->paid_guests_count) }}</td></tr>
@empty<tr><td colspan="7" class="p07-muted">No events match this report period.</td></tr>@endforelse
</tbody></table></div></div>
<div class="p08-section-heading"><div><span class="p07-eyebrow">GUEST-LEVEL LEDGER</span><h2>What each guest paid</h2><p>Open a guest record to review every payment, refund and outstanding amount.</p></div><span class="p08-unpaid-pill">{{ number_format($unpaidGuests) }} unpaid / incomplete</span></div>
<form method="GET" action="{{ route('workspace.revenue.index') }}" class="p07-filters p08-guest-filters">
    <input type="date" name="date_from" value="{{ $filters['date_from'] }}"><input type="date" name="date_to" value="{{ $filters['date_to'] }}">
    @if($filters['event_id'])<input type="hidden" name="event_id" value="{{ $filters['event_id'] }}">@endif
    <input name="search" value="{{ request('search') }}" placeholder="Search guest name, email or ticket code">
    <select name="payment_status"><option value="">All payment statuses</option>@foreach(['not_required','unpaid','pending','partially_paid','paid','partially_refunded','refunded','failed','expired'] as $status)<option value="{{ $status }}" @selected(request('payment_status')===$status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select>
    <button class="p07-button p07-button-secondary">Search guests</button>
</form>
<div class="p07-panel p08-table-panel"><div class="p07-table-wrap"><table class="p07-table"><thead><tr><th>Guest</th><th>Event</th><th>Ticket price</th><th>Collected</th><th>Refunded</th><th>Net received</th><th>Payment status</th><th></th></tr></thead><tbody>
@forelse($guests as $guest)
@php($currency=$guest->ticket_currency ?: 'USD')
@php($collected=(float)($guest->collected_total ?? 0))
@php($refunded=(float)($guest->refunded_total ?? 0))
<tr><td><strong>{{ $guest->full_name }}</strong><small>{{ $guest->email }}</small></td><td>{{ $guest->event?->title }}</td><td>{{ $currency==='KHR'?'៛':'$' }}{{ number_format((float)$guest->ticket_amount,$currency==='KHR'?0:2) }}</td><td>{{ $currency==='KHR'?'៛':'$' }}{{ number_format($collected,$currency==='KHR'?0:2) }}</td><td class="p08-negative">{{ $currency==='KHR'?'៛':'$' }}{{ number_format($refunded,$currency==='KHR'?0:2) }}</td><td><strong>{{ $currency==='KHR'?'៛':'$' }}{{ number_format(max(0,$collected-$refunded),$currency==='KHR'?0:2) }}</strong></td><td><span class="p08-payment-status p08-status-{{ $guest->payment_status }}">{{ ucfirst(str_replace('_',' ',$guest->payment_status)) }}</span></td><td><a class="p08-view-link" href="{{ route('workspace.revenue.guests.show',$guest->id) }}">Details →</a></td></tr>
@empty<tr><td colspan="8" class="p07-muted">No guests match these filters.</td></tr>@endforelse
</tbody></table></div><div class="p07-pagination">{{ $guests->links() }}</div></div>
@if(in_array($currentOrganizationRole,['owner','admin','manager'],true))
<div class="p08-section-heading"><div><span class="p07-eyebrow">MANUAL FINANCIAL ENTRIES</span><h2>Record other income or expenses</h2><p>Use these for sponsorships, booth fees, merchandise, venue, catering and other event costs.</p></div></div>
<div class="p08-entry-grid">
<section class="p07-panel p08-entry-card"><h3>＋ Other event income</h3><form method="POST" action="{{ route('workspace.revenue.other-income.store') }}" class="p08-entry-form">@csrf<label>Event<select name="event_id" required><option value="">Choose event</option>@foreach($eventOptions as $event)<option value="{{ $event->id }}">{{ $event->title }} ({{ $event->ticket_currency }})</option>@endforeach</select></label><label>Description<input name="description" maxlength="180" placeholder="Sponsor contribution" required></label><label>Category<select name="category"><option value="sponsorship">Sponsorship</option><option value="booth">Booth fees</option><option value="merchandise">Merchandise</option><option value="donation">Donation</option><option value="other">Other</option></select></label><label>Amount<input type="number" name="amount" min="0.01" step="0.01" required></label><label>Received date<input type="datetime-local" name="received_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label><label>Reference<input name="reference" maxlength="120" placeholder="Receipt or transfer reference"></label><label class="p08-entry-full">Note<textarea name="note" rows="2" maxlength="1000"></textarea></label><button class="p07-button p07-button-primary">Save income</button></form></section>
<section class="p07-panel p08-entry-card"><h3>− Record event expense</h3><form method="POST" action="{{ route('workspace.revenue.expenses.store') }}" class="p08-entry-form">@csrf<label>Event<select name="event_id" required><option value="">Choose event</option>@foreach($eventOptions as $event)<option value="{{ $event->id }}">{{ $event->title }} ({{ $event->ticket_currency }})</option>@endforeach</select></label><label>Description<input name="description" maxlength="180" placeholder="Venue rental" required></label><label>Category<select name="category"><option value="venue">Venue</option><option value="catering">Catering</option><option value="marketing">Marketing</option><option value="staff">Staff</option><option value="transport">Transport</option><option value="equipment">Equipment</option><option value="other">Other</option></select></label><label>Amount<input type="number" name="amount" min="0.01" step="0.01" required></label><label>Expense date<input type="datetime-local" name="incurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label><label>Reference<input name="reference" maxlength="120" placeholder="Invoice number"></label><label class="p08-entry-full">Note<textarea name="note" rows="2" maxlength="1000"></textarea></label><button class="p07-button p07-button-primary">Save expense</button></form></section>
</div>
@endif
<div class="p08-section-heading"><div><span class="p07-eyebrow">RECENT LEDGER ACTIVITY</span><h2>Latest guest payments</h2></div></div>
<div class="p07-panel p08-ledger-list">
@forelse($recentPayments as $payment)
<div class="p08-ledger-row"><div class="p08-ledger-icon {{ $payment->status==='paid'?'is-paid':'' }}">{{ $payment->status==='paid'?'✓':'◷' }}</div><div class="p08-ledger-main"><strong>{{ $payment->registration?->full_name ?: 'Guest' }}</strong><small>{{ $payment->event?->title }} · {{ strtoupper(str_replace('_',' ',$payment->method)) }} · {{ $payment->paid_at?->format('d M, g:i A') ?: $payment->created_at->format('d M, g:i A') }}</small></div><strong class="p08-ledger-amount">{{ $payment->currency==='KHR'?'៛':'$' }}{{ number_format((float)$payment->amount,$payment->currency==='KHR'?0:2) }}</strong><span class="p08-payment-status p08-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></div>
@empty<div class="p07-muted">No guest payments have been recorded yet.</div>@endforelse
</div>
<div class="p08-entry-grid p08-recent-entry-grid">
<section class="p07-panel p08-mini-list"><h3>Other income</h3>@forelse($recentOtherIncome as $entry)<div><span>{{ $entry->description }}<small>{{ $entry->event?->title }} · {{ $entry->received_at?->format('d M Y') }}</small></span><strong>{{ $entry->currency==='KHR'?'៛':'$' }}{{ number_format((float)$entry->amount,$entry->currency==='KHR'?0:2) }}</strong></div>@empty<p class="p07-muted">No other income entries.</p>@endforelse</section>
<section class="p07-panel p08-mini-list"><h3>Expenses</h3>@forelse($recentExpenses as $entry)<div><span>{{ $entry->description }}<small>{{ $entry->event?->title }} · {{ $entry->incurred_at?->format('d M Y') }}</small></span><strong class="p08-negative">− {{ $entry->currency==='KHR'?'៛':'$' }}{{ number_format((float)$entry->amount,$entry->currency==='KHR'?0:2) }}</strong></div>@empty<p class="p07-muted">No expenses recorded.</p>@endforelse</section>
</div>
@endsection
