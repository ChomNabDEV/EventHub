<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationConfirmationMail;
use App\Models\Event;
use App\Models\EventExpense;
use App\Models\EventOtherIncome;
use App\Models\EventPayment;
use App\Models\EventRefund;
use App\Models\Registration;
use App\Services\RegistrationFinancials;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RevenueController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $filters = $this->filters($request, $organization->id);
        $from = Carbon::parse($filters['date_from'])->startOfDay();
        $to = Carbon::parse($filters['date_to'])->endOfDay();
        $eventIds = $organization->events()->select('id');

        $currencyTotals = collect(['USD', 'KHR'])->mapWithKeys(function (string $currency) use ($organization, $from, $to, $eventIds): array {
            $gross = EventPayment::query()->where('organization_id', $organization->id)->where('currency', $currency)
                ->where('status', 'paid')->whereBetween('paid_at', [$from, $to])->sum('amount');
            $refunds = EventRefund::query()->where('organization_id', $organization->id)->where('currency', $currency)
                ->where('status', 'processed')->whereBetween('processed_at', [$from, $to])->sum('amount');
            $other = EventOtherIncome::query()->where('organization_id', $organization->id)->where('currency', $currency)
                ->whereBetween('received_at', [$from, $to])->sum('amount');
            $expenses = EventExpense::query()->where('organization_id', $organization->id)->where('currency', $currency)
                ->whereBetween('incurred_at', [$from, $to])->sum('amount');
            $paidGuests = EventPayment::query()->where('organization_id', $organization->id)->where('currency', $currency)
                ->where('status', 'paid')->whereBetween('paid_at', [$from, $to])->distinct('registration_id')->count('registration_id');

            return [$currency => [
                'gross' => (float) $gross,
                'refunds' => (float) $refunds,
                'net_ticket_income' => (float) $gross - (float) $refunds,
                'other_income' => (float) $other,
                'expenses' => (float) $expenses,
                'event_result' => (float) $gross - (float) $refunds + (float) $other - (float) $expenses,
                'paid_guests' => $paidGuests,
                'average_per_guest' => $paidGuests > 0 ? ((float) $gross - (float) $refunds) / $paidGuests : 0,
            ]];
        });

        $events = Event::query()->where('organization_id', $organization->id)
            ->when($filters['event_id'], fn ($query) => $query->whereKey($filters['event_id']))
            ->withSum(['eventPayments as gross_collected' => fn ($query) => $query->where('status', 'paid')->whereBetween('paid_at', [$from, $to])], 'amount')
            ->withSum(['eventRefunds as refunds_total' => fn ($query) => $query->where('status', 'processed')->whereBetween('processed_at', [$from, $to])], 'amount')
            ->withSum(['otherIncomes as additional_income_total' => fn ($query) => $query->whereBetween('received_at', [$from, $to])], 'amount')
            ->withSum(['expenses as expense_total' => fn ($query) => $query->whereBetween('incurred_at', [$from, $to])], 'amount')
            ->withCount(['registrations as paid_guests_count' => fn ($query) => $query->whereIn('payment_status', ['paid', 'partially_refunded'])->whereBetween('payment_confirmed_at', [$from, $to])])
            ->orderByDesc('starts_at')->get();

        $guestQuery = Registration::query()->with('event:id,title,ticket_currency')
            ->whereIn('event_id', $eventIds)
            ->whereBetween('created_at', [$from, $to])
            ->withSum(['payments as collected_total' => fn ($query) => $query->where('status', 'paid')], 'amount')
            ->withSum(['refunds as refunded_total' => fn ($query) => $query->where('status', 'processed')], 'amount')
            ->when($filters['event_id'], fn ($query) => $query->where('event_id', $filters['event_id']))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->query('search'));
                $query->where(fn ($nested) => $nested->where('full_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('ticket_code', 'like', "%{$term}%"));
            })
            ->when(in_array($request->query('payment_status'), ['not_required', 'unpaid', 'pending', 'partially_paid', 'paid', 'partially_refunded', 'refunded', 'failed', 'expired'], true), fn ($query) => $query->where('payment_status', $request->query('payment_status')));

        $guests = $guestQuery->latest()->paginate(12)->withQueryString();
        $unpaidGuests = Registration::query()->whereIn('event_id', $eventIds)->whereIn('status', ['registered', 'checked_in'])
            ->whereIn('payment_status', ['unpaid', 'pending', 'partially_paid', 'failed', 'expired'])
            ->when($filters['event_id'], fn ($query) => $query->where('event_id', $filters['event_id']))->count();
        $recentPayments = EventPayment::query()->with(['event:id,title', 'registration:id,full_name,email,ticket_code'])
            ->where('organization_id', $organization->id)->whereIn('status', ['paid', 'pending', 'failed', 'expired'])
            ->latest()->limit(8)->get();
        $eventOptions = $organization->events()->orderBy('title')->get(['id', 'title', 'ticket_currency']);
        $recentOtherIncome = EventOtherIncome::query()->with('event:id,title')->where('organization_id', $organization->id)->latest('received_at')->limit(6)->get();
        $recentExpenses = EventExpense::query()->with('event:id,title')->where('organization_id', $organization->id)->latest('incurred_at')->limit(6)->get();

        return view('workspace.revenue.index', compact(
            'organization', 'filters', 'currencyTotals', 'events', 'guests', 'unpaidGuests',
            'recentPayments', 'eventOptions', 'recentOtherIncome', 'recentExpenses'
        ));
    }

    public function guest(Request $request, int $registration): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $guest = Registration::query()->with(['event', 'payments.refunds', 'refunds.payment'])
            ->whereKey($registration)
            ->whereHas('event', fn ($query) => $query->where('organization_id', $organization->id))
            ->firstOrFail();

        $gross = (float) $guest->payments()->where('status', 'paid')->sum('amount');
        $refunded = (float) $guest->refunds()->where('status', 'processed')->sum('amount');
        $net = max(0, $gross - $refunded);
        $outstanding = max(0, (float) $guest->ticket_amount - $gross);
        $overpaid = max(0, $gross - (float) $guest->ticket_amount);

        return view('workspace.revenue.guest', compact('guest', 'gross', 'refunded', 'net', 'outstanding', 'overpaid'));
    }

    public function storeManualPayment(Request $request, int $registration, RegistrationFinancials $financials): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'other'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $becameSettled = DB::transaction(function () use ($organization, $registration, $data, $financials): bool {
            $guest = Registration::query()->whereKey($registration)
                ->whereHas('event', fn ($query) => $query->where('organization_id', $organization->id))
                ->lockForUpdate()->firstOrFail();
            if ((float) $guest->ticket_amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'This is a free ticket and does not require payment.']);
            }
            if ($guest->status === 'cancelled' || $guest->payment_status === 'refunded') {
                throw ValidationException::withMessages(['amount' => 'This registration is cancelled or fully refunded.']);
            }
            if ($guest->payments()->where('method', 'aba_payway_khqr')->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['amount' => 'An ABA KHQR payment is still pending for this guest. Verify or let that QR expire before recording another payment, to avoid collecting twice.']);
            }

            $gross = (float) $guest->payments()->where('status', 'paid')->sum('amount');
            $remaining = max(0, (float) $guest->ticket_amount - $gross);
            $amount = (float) $data['amount'];
            $this->validateCurrencyAmount($amount, $guest->ticket_currency, 'amount');
            if ($amount > $remaining + 0.00001) {
                throw ValidationException::withMessages(['amount' => 'The payment cannot exceed the remaining ticket balance of '.number_format($remaining, 2).' '.$guest->ticket_currency.'.']);
            }

            EventPayment::create([
                'organization_id' => $organization->id,
                'event_id' => $guest->event_id,
                'registration_id' => $guest->id,
                'amount' => $amount,
                'currency' => $guest->ticket_currency,
                'method' => $data['method'],
                'status' => 'paid',
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'recorded_by' => auth()->id(),
                'paid_at' => now(),
            ]);

            return $financials->refresh($guest)['became_settled'];
        }, 3);

        if ($becameSettled) {
            $guest = Registration::query()->with('event')->find($registration);
            if ($guest) {
                try {
                    Mail::to($guest->email)->send(new RegistrationConfirmationMail($guest, $guest->locale ?: 'en'));
                } catch (Throwable $exception) {
                    Log::warning('EventHub manually paid ticket confirmation email could not be sent.', ['registration_id' => $guest->id, 'error' => $exception->getMessage()]);
                }
            }
        }

        return redirect()->route('workspace.revenue.guests.show', $registration)->with('success', 'Payment recorded in the event ledger.');
    }

    public function recordRefund(Request $request, int $payment, RegistrationFinancials $financials): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'reason' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $registrationId = DB::transaction(function () use ($organization, $payment, $data, $financials): int {
            $eventPayment = EventPayment::query()->whereKey($payment)
                ->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            if ($eventPayment->status !== 'paid') {
                throw ValidationException::withMessages(['amount' => 'Only successfully collected payments can be refunded.']);
            }

            $alreadyRefunded = (float) $eventPayment->refunds()->where('status', 'processed')->sum('amount');
            $refundable = max(0, (float) $eventPayment->amount - $alreadyRefunded);
            $amount = (float) $data['amount'];
            $this->validateCurrencyAmount($amount, $eventPayment->currency, 'amount');
            if ($amount > $refundable + 0.00001) {
                throw ValidationException::withMessages(['amount' => 'Refund exceeds the remaining refundable amount of '.number_format($refundable, 2).' '.$eventPayment->currency.'.']);
            }

            EventRefund::create([
                'organization_id' => $eventPayment->organization_id,
                'event_id' => $eventPayment->event_id,
                'registration_id' => $eventPayment->registration_id,
                'event_payment_id' => $eventPayment->id,
                'amount' => $amount,
                'currency' => $eventPayment->currency,
                'status' => 'processed',
                'method' => 'manual_recorded',
                'reference' => $data['reference'] ?? null,
                'reason' => $data['reason'],
                'processed_by' => auth()->id(),
                'processed_at' => now(),
            ]);

            $financials->refresh(Registration::query()->findOrFail($eventPayment->registration_id));
            return $eventPayment->registration_id;
        }, 3);

        return redirect()->route('workspace.revenue.guests.show', $registrationId)
            ->with('success', 'Refund recorded. This entry assumes the money was refunded outside EventHub.');
    }

    public function storeOtherIncome(Request $request): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'event_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['sponsorship', 'booth', 'merchandise', 'donation', 'other'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:120'],
            'received_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $event = $organization->events()->findOrFail($data['event_id']);
        $this->validateCurrencyAmount((float) $data['amount'], $event->ticket_currency, 'amount');
        EventOtherIncome::create([
            'organization_id' => $organization->id,
            'event_id' => $event->id,
            'description' => $data['description'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'currency' => $event->ticket_currency,
            'reference' => $data['reference'] ?? null,
            'received_at' => $data['received_at'],
            'recorded_by' => auth()->id(),
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Additional event income recorded.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'event_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['venue', 'catering', 'marketing', 'staff', 'transport', 'equipment', 'other'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'reference' => ['nullable', 'string', 'max:120'],
            'incurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $event = $organization->events()->findOrFail($data['event_id']);
        $this->validateCurrencyAmount((float) $data['amount'], $event->ticket_currency, 'amount');
        EventExpense::create([
            'organization_id' => $organization->id,
            'event_id' => $event->id,
            'description' => $data['description'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'currency' => $event->ticket_currency,
            'reference' => $data['reference'] ?? null,
            'incurred_at' => $data['incurred_at'],
            'recorded_by' => auth()->id(),
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Event expense recorded.');
    }

    public function deleteOtherIncome(Request $request, int $income): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $record = EventOtherIncome::query()->where('organization_id', $organization->id)->findOrFail($income);
        $record->delete();
        return back()->with('success', 'Additional income entry deleted.');
    }

    public function deleteExpense(Request $request, int $expense): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $record = EventExpense::query()->where('organization_id', $organization->id)->findOrFail($expense);
        $record->delete();
        return back()->with('success', 'Expense entry deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $filters = $this->filters($request, $organization->id);
        $from = Carbon::parse($filters['date_from'])->startOfDay();
        $to = Carbon::parse($filters['date_to'])->endOfDay();
        $query = Registration::query()->with('event:id,title,ticket_currency')
            ->whereHas('event', fn ($eventQuery) => $eventQuery->where('organization_id', $organization->id))
            ->whereBetween('created_at', [$from, $to])
            ->withSum(['payments as collected_total' => fn ($paymentQuery) => $paymentQuery->where('status', 'paid')], 'amount')
            ->withSum(['refunds as refunded_total' => fn ($refundQuery) => $refundQuery->where('status', 'processed')], 'amount')
            ->when($filters['event_id'], fn ($q) => $q->where('event_id', $filters['event_id']));

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if (! $out) return;
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Event', 'Guest', 'Email', 'Ticket code', 'Ticket price', 'Currency', 'Collected', 'Refunded', 'Net ticket income', 'Outstanding', 'Payment status', 'Registration status']);
            $query->orderBy('id')->chunk(300, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    $collected = (float) ($row->collected_total ?? 0);
                    $refunded = (float) ($row->refunded_total ?? 0);
                    fputcsv($out, [
                        $row->event?->title ?? '', $row->full_name, $row->email, $row->ticket_code,
                        $row->ticket_amount, $row->ticket_currency, $collected, $refunded,
                        max(0, $collected - $refunded), max(0, (float) $row->ticket_amount - $collected),
                        $row->payment_status, $row->status,
                    ]);
                }
            });
            fclose($out);
        }, 'eventhub-guest-income-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private',
        ]);
    }

    private function filters(Request $request, int $organizationId): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'event_id' => ['nullable', 'integer'],
        ]);
        $eventId = $validated['event_id'] ?? null;
        if ($eventId && ! Event::query()->where('organization_id', $organizationId)->whereKey($eventId)->exists()) {
            abort(404);
        }

        $dateFrom = Carbon::parse($validated['date_from'] ?? now()->subDays(29)->toDateString());
        $dateTo = Carbon::parse($validated['date_to'] ?? now()->toDateString());
        if ($dateFrom->diffInDays($dateTo) > 365) {
            throw ValidationException::withMessages(['date_to' => 'Choose a reporting period of 366 days or fewer.']);
        }

        return [
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateTo->toDateString(),
            'event_id' => $eventId,
        ];
    }

    private function validateCurrencyAmount(float $amount, string $currency, string $field): void
    {
        if ($currency === 'KHR' && ($amount < 100 || floor($amount) !== $amount)) {
            throw ValidationException::withMessages([$field => 'KHR amounts must be whole numbers of at least 100៛.']);
        }
        if ($currency === 'USD' && $amount < 0.01) {
            throw ValidationException::withMessages([$field => 'USD amounts must be at least $0.01.']);
        }
    }
}
