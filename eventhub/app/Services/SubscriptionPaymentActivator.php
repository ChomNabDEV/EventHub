<?php

namespace App\Services;

use App\Models\BillingPayment;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubscriptionPaymentActivator
{
    /** Activate a subscription only from an approved, amount-matched ABA verification response. */
    public function activateFromVerifiedResponse(BillingPayment $payment, array $gatewayData): bool
    {
        $status = strtoupper((string) ($gatewayData['payment_status'] ?? ''));
        $statusCode = (string) ($gatewayData['payment_status_code'] ?? '');

        if ($status !== 'APPROVED' || $statusCode !== '0') {
            return false;
        }

        $actualCurrency = strtoupper((string) ($gatewayData['payment_currency'] ?? ''));
        $expectedCurrency = strtoupper((string) $payment->currency);
        $actualAmount = $gatewayData['payment_amount'] ?? null;

        if ($actualAmount === null || $actualCurrency !== $expectedCurrency) {
            throw new RuntimeException('The verified ABA payment currency does not match the subscription invoice.');
        }

        if (number_format((float) $actualAmount, 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '')) {
            throw new RuntimeException('The verified ABA payment amount does not match the subscription invoice.');
        }

        return DB::transaction(function () use ($payment, $gatewayData): bool {
            $lockedPayment = BillingPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status === 'paid') {
                return true;
            }

            if ($lockedPayment->status !== 'pending' || $lockedPayment->method !== 'aba_payway_khqr') {
                return false;
            }

            $subscription = OrganizationSubscription::query()
                ->lockForUpdate()
                ->find($lockedPayment->subscription_id);

            if (! $subscription || $subscription->status !== 'pending') {
                return false;
            }

            $organization = Organization::query()->lockForUpdate()->findOrFail($lockedPayment->organization_id);
            $now = now();
            $plan = $subscription->plan()->firstOrFail();

            $organization->subscriptions()
                ->whereIn('status', ['active', 'trialing'])
                ->where('id', '!=', $subscription->id)
                ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

            $endDate = match (strtolower((string) $plan->billing_interval)) {
                'year', 'yearly', 'annual', 'annually' => $now->copy()->addYear(),
                'week', 'weekly' => $now->copy()->addWeek(),
                default => $now->copy()->addMonth(),
            };

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => $now,
                'gateway_apv' => (string) ($gatewayData['apv'] ?? ''),
                'gateway_payment_type' => (string) ($gatewayData['payment_type'] ?? ''),
                'gateway_bank_ref' => (string) ($gatewayData['bank_ref'] ?? ''),
                'gateway_verified_at' => $now,
            ]);

            $subscription->update([
                'status' => 'active',
                'started_at' => $now,
                'ends_at' => $endDate,
            ]);

            return true;
        }, 3);
    }

    public function expirePendingPayment(BillingPayment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = BillingPayment::query()->lockForUpdate()->find($payment->id);
            if (! $lockedPayment || $lockedPayment->status !== 'pending') {
                return;
            }

            $lockedPayment->update(['status' => 'expired']);
            OrganizationSubscription::query()
                ->whereKey($lockedPayment->subscription_id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);
        }, 3);
    }

    public function failPendingPayment(BillingPayment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = BillingPayment::query()->lockForUpdate()->find($payment->id);
            if (! $lockedPayment || $lockedPayment->status !== 'pending') {
                return;
            }

            $lockedPayment->update(['status' => 'failed']);
            OrganizationSubscription::query()
                ->whereKey($lockedPayment->subscription_id)
                ->where('status', 'pending')
                ->update(['status' => 'failed']);
        }, 3);
    }
}
