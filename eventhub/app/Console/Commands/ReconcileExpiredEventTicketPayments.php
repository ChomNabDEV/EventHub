<?php

namespace App\Console\Commands;

use App\Models\EventPayment;
use App\Services\EventTicketPaymentActivator;
use App\Services\PayWayGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileExpiredEventTicketPayments extends Command
{
    protected $signature = 'event-payments:reconcile-expired';

    protected $description = 'Verify expired ABA event-ticket QR payments and release seats only after gateway verification';

    public function handle(PayWayGateway $payWay, EventTicketPaymentActivator $activator): int
    {
        $processed = 0;
        EventPayment::query()
            ->where('method', 'aba_payway_khqr')
            ->where('status', 'pending')
            ->whereNotNull('gateway_expires_at')
            ->where('gateway_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($payments) use ($payWay, $activator, &$processed): void {
                foreach ($payments as $payment) {
                    try {
                        // Never free a reserved seat based solely on the local expiry timestamp.
                        // First ask ABA whether the guest actually completed payment.
                        $gatewayData = $payWay->checkTransaction((string) $payment->gateway_transaction_id);
                        $activator->activateFromVerifiedResponse($payment, $gatewayData);
                        $payment->refresh();
                        if ($payment->status === 'pending') {
                            $activator->expire($payment);
                        }
                        $processed++;
                    } catch (Throwable $exception) {
                        Log::warning('Expired event-ticket payment could not be reconciled; it remains pending.', [
                            'event_payment_id' => $payment->id,
                            'transaction_id' => $payment->gateway_transaction_id,
                            'exception' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Reconciled {$processed} expired event-ticket payment(s).");
        return self::SUCCESS;
    }
}
