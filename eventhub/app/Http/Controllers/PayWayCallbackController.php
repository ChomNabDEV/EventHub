<?php

namespace App\Http\Controllers;

use App\Models\BillingPayment;
use App\Models\EventPayment;
use App\Services\EventTicketPaymentActivator;
use App\Services\PayWayGateway;
use App\Services\SubscriptionPaymentActivator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PayWayCallbackController extends Controller
{
    /**
     * ABA callbacks are notifications only. The server-side Check Transaction
     * response is the authority for both subscription and guest-ticket payments.
     */
    public function handle(
        Request $request,
        PayWayGateway $payWay,
        SubscriptionPaymentActivator $subscriptionActivator,
        EventTicketPaymentActivator $eventActivator,
    ): JsonResponse {
        $tranId = trim((string) $request->input('tran_id', ''));
        if ($tranId === '' || strlen($tranId) > 20) {
            return response()->json(['received' => false, 'message' => 'Invalid transaction reference.'], 400);
        }

        $subscriptionPayment = BillingPayment::query()
            ->where('gateway_transaction_id', $tranId)
            ->where('method', 'aba_payway_khqr')
            ->first();
        $eventPayment = $subscriptionPayment ? null : EventPayment::query()
            ->where('gateway_transaction_id', $tranId)
            ->where('method', 'aba_payway_khqr')
            ->first();

        // Do not make an outbound gateway request for arbitrary/unknown IDs.
        if (! $subscriptionPayment && ! $eventPayment) {
            return response()->json(['received' => true]);
        }
        if ($subscriptionPayment && $subscriptionPayment->status !== 'pending') {
            return response()->json(['received' => true]);
        }
        if ($eventPayment && ! in_array($eventPayment->status, ['pending', 'expired'], true)) {
            return response()->json(['received' => true]);
        }

        try {
            $gatewayData = $payWay->checkTransaction($tranId);

            if ($subscriptionPayment) {
                $subscriptionActivator->activateFromVerifiedResponse($subscriptionPayment, $gatewayData);
                $subscriptionPayment->refresh();
                if ($subscriptionPayment->status === 'pending'
                    && $subscriptionPayment->gateway_expires_at
                    && now()->greaterThanOrEqualTo($subscriptionPayment->gateway_expires_at)
                ) {
                    $subscriptionActivator->expirePendingPayment($subscriptionPayment);
                }
            } elseif ($eventPayment) {
                $eventActivator->activateFromVerifiedResponse($eventPayment, $gatewayData);
                $eventPayment->refresh();
                if ($eventPayment->status === 'pending'
                    && $eventPayment->gateway_expires_at
                    && now()->greaterThanOrEqualTo($eventPayment->gateway_expires_at)
                ) {
                    $eventActivator->expire($eventPayment);
                }
            }
        } catch (Throwable $exception) {
            Log::warning('ABA PayWay callback verification was deferred.', [
                'transaction_id' => $tranId,
                'billing_payment_id' => $subscriptionPayment?->id,
                'event_payment_id' => $eventPayment?->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        // Return 200 so ABA does not endlessly retry. The checkout page and
        // scheduled reconciler can safely verify the transaction again.
        return response()->json(['received' => true]);
    }
}
