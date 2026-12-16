<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPayment;
use App\Models\Registration;
use App\Services\EventTicketPaymentActivator;
use App\Services\PayWayGateway;
use App\Services\RegistrationFinancials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class EventTicketPaymentController extends Controller
{
    public function show(string $ticketCode): View|RedirectResponse
    {
        $registration = Registration::query()->with(['event', 'payments' => fn ($query) => $query->latest()])
            ->where('ticket_code', $ticketCode)->firstOrFail();

        if (in_array($registration->payment_status, ['not_required', 'paid', 'partially_refunded'], true)) {
            return redirect()->route('registrations.confirmation', $registration->ticket_code);
        }

        $payment = $registration->payments->first();
        $qrImage = null;
        $isExpired = $payment && ($payment->status === 'expired'
            || ($payment->gateway_expires_at && now()->greaterThanOrEqualTo($payment->gateway_expires_at)));
        $canRetry = $isExpired
            || in_array($registration->cancel_reason, ['payment_expired', 'payment_failed'], true)
            || in_array($registration->payment_status, ['expired', 'failed', 'unpaid'], true);

        if ($payment?->gateway_qr_image && $payment->status === 'pending' && ! $isExpired) {
            $qrImage = str_starts_with($payment->gateway_qr_image, 'data:image/')
                ? $payment->gateway_qr_image
                : 'data:image/png;base64,'.$payment->gateway_qr_image;
        }

        return response()->view('public.registrations.payment', compact('registration', 'payment', 'qrImage', 'canRetry', 'isExpired'))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function check(
        string $ticketCode,
        PayWayGateway $payWay,
        EventTicketPaymentActivator $activator,
    ): JsonResponse {
        $registration = Registration::query()->where('ticket_code', $ticketCode)->firstOrFail();
        $payment = $registration->payments()->latest()->first();
        if (! $payment || ! $payment->gateway_transaction_id) {
            return response()->json(['status' => $registration->payment_status, 'message' => 'No active payment transaction was found.'], 404);
        }

        if (in_array($payment->status, ['paid', 'failed', 'cancelled'], true)) {
            return response()->json([
                'status' => $payment->status,
                'payment_status' => $registration->fresh()->payment_status,
                'redirect' => $payment->status === 'paid' ? route('registrations.confirmation', $registration->ticket_code) : null,
            ]);
        }

        try {
            // A callback is only a notification; the server-side Check API is authoritative.
            $gatewayData = $payWay->checkTransaction((string) $payment->gateway_transaction_id);
            $activator->activateFromVerifiedResponse($payment, $gatewayData);
            $payment->refresh();

            if ($payment->status === 'pending' && $payment->gateway_expires_at && now()->greaterThanOrEqualTo($payment->gateway_expires_at)) {
                $activator->expire($payment);
                $payment->refresh();
            }

            $registration->refresh();
            $paid = $payment->status === 'paid' && in_array($registration->payment_status, ['paid', 'partially_refunded'], true);

            return response()->json([
                'status' => $payment->status,
                'payment_status' => $registration->payment_status,
                'message' => $paid
                    ? 'Payment confirmed. Your ticket is ready.'
                    : ($payment->status === 'expired' ? 'The QR has expired. Generate a new payment QR to continue.' : 'Payment is still waiting for confirmation.'),
                'redirect' => $paid ? route('registrations.confirmation', $registration->ticket_code) : null,
            ]);
        } catch (Throwable $exception) {
            Log::warning('EventHub guest ticket payment check failed.', [
                'event_payment_id' => $payment->id,
                'registration_id' => $registration->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => $payment->status,
                'message' => 'Payment status could not be checked. Please try again in a moment.',
            ], 503);
        }
    }

    public function retry(
        string $ticketCode,
        Request $request,
        PayWayGateway $payWay,
        EventTicketPaymentActivator $activator,
        RegistrationFinancials $financials,
    ): RedirectResponse {
        $registration = Registration::query()->with('event')->where('ticket_code', $ticketCode)->firstOrFail();
        $latestPayment = $registration->payments()->latest()->first();

        // Reconcile an overdue QR before allowing a replacement transaction.
        if ($latestPayment && $latestPayment->status === 'pending'
            && $latestPayment->gateway_expires_at && now()->greaterThanOrEqualTo($latestPayment->gateway_expires_at)
        ) {
            try {
                $gatewayData = $payWay->checkTransaction((string) $latestPayment->gateway_transaction_id);
                $activator->activateFromVerifiedResponse($latestPayment, $gatewayData);
                $latestPayment->refresh();
                if ($latestPayment->status === 'paid') {
                    return redirect()->route('registrations.confirmation', $registration->ticket_code)->with('success', 'Your payment has been confirmed.');
                }
                $activator->expire($latestPayment);
            } catch (Throwable $exception) {
                Log::warning('EventHub expired ticket QR could not be reconciled before retry.', ['event_payment_id' => $latestPayment->id, 'error' => $exception->getMessage()]);
                return back()->with('error', 'We could not verify the previous QR payment with ABA. Please try again shortly so you are not charged twice.');
            }
        }

        $created = DB::transaction(function () use ($registration, $request, $financials): array {
            $lockedRegistration = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $event = Event::query()->lockForUpdate()->findOrFail($lockedRegistration->event_id);

            if ($event->status !== 'published' || $event->starts_at->isPast()
                || ($event->organization_id && $event->organization?->status !== 'active')
            ) {
                return ['error' => 'This event is no longer accepting payments.'];
            }

            if (in_array($lockedRegistration->payment_status, ['paid', 'partially_refunded', 'not_required'], true)) {
                return ['done' => true];
            }

            if ($lockedRegistration->status === 'cancelled') {
                if (! in_array($lockedRegistration->cancel_reason, ['payment_expired', 'payment_failed'], true)) {
                    return ['error' => 'This registration was cancelled by the organizer and cannot be reopened here.'];
                }
                $active = $event->registrations()->whereIn('status', ['registered', 'checked_in'])->count();
                if ($active >= $event->capacity) {
                    return ['error' => 'The event has no remaining seats. Please contact the organizer.'];
                }
                $lockedRegistration->forceFill(['status' => 'registered', 'cancel_reason' => null])->save();
            }

            $activePending = $lockedRegistration->payments()->where('status', 'pending')->where('gateway_expires_at', '>', now())->latest()->first();
            if ($activePending && $activePending->gateway_qr_image) {
                return ['payment' => $activePending];
            }

            $state = $financials->refresh($lockedRegistration);
            $outstanding = max(0, round((float) $lockedRegistration->ticket_amount - $state['gross_paid'], 2));
            if ($outstanding <= 0) {
                return ['done' => true];
            }

            $payment = EventPayment::create([
                'organization_id' => $event->organization_id,
                'event_id' => $event->id,
                'registration_id' => $lockedRegistration->id,
                'amount' => $outstanding,
                'currency' => $lockedRegistration->ticket_currency,
                'method' => 'aba_payway_khqr',
                'status' => 'pending',
                'note' => 'Guest event ticket payment retry',
            ]);
            $lockedRegistration->forceFill(['payment_status' => 'pending', 'payment_due_at' => now()->addMinutes(max(3, min(120, (int) config('payway.lifetime_minutes', 10))))])->save();

            return ['payment' => $payment, 'registration' => $lockedRegistration, 'event' => $event];
        }, 3);

        if (isset($created['error'])) {
            return back()->with('error', $created['error']);
        }
        if (! empty($created['done'])) {
            return redirect()->route('registrations.confirmation', $registration->ticket_code);
        }

        /** @var EventPayment $payment */
        $payment = $created['payment'];
        if ($payment->gateway_qr_image) {
            return redirect()->route('event-tickets.payment', $ticketCode);
        }

        try {
            $transactionId = $payWay->createTransactionId();
            $payment->update(['gateway_transaction_id' => $transactionId]);
            $qr = $payWay->createEventTicketQr($payment, $created['registration'], $created['event'], $transactionId);
            $payment->update([
                'gateway_transaction_id' => $qr['transaction_id'],
                'gateway_qr_string' => $qr['qr_string'],
                'gateway_qr_image' => $qr['qr_image'],
                'gateway_deeplink' => $qr['deeplink'],
                'gateway_checkout_url' => $qr['checkout_qr_url'],
                'gateway_expires_at' => $qr['expires_at'],
            ]);
            $created['registration']->update(['payment_due_at' => $qr['expires_at']]);
        } catch (Throwable $exception) {
            $activator->fail($payment);
            Log::error('ABA PayWay event ticket retry QR creation failed.', ['event_payment_id' => $payment->id, 'exception' => $exception->getMessage()]);
            return redirect()->route('event-tickets.payment', $ticketCode)->with('error', 'A new payment QR could not be created. Please try again later.');
        }

        return redirect()->route('event-tickets.payment', $ticketCode)->with('success', 'A new payment QR has been generated.');
    }
}
