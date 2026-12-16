<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\BillingPayment;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\SubscriptionPlan;
use App\Services\PayWayGateway;
use App\Services\SubscriptionPaymentActivator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $plans = SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get();
        $currentSubscription = $organization->currentSubscription()->with('plan')->first();
        $payments = $organization->payments()->with('subscription.plan')->latest()->limit(20)->get();

        return view('workspace.billing.index', compact('organization', 'plans', 'currentSubscription', 'payments'));
    }

    public function requestPlan(Request $request, PayWayGateway $payWay): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'payment_method' => ['nullable', Rule::in(['aba_payway_khqr', 'manual_bank_transfer'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($data['plan_id']);
        $paymentMethod = $data['payment_method'] ?? 'aba_payway_khqr';

        $result = DB::transaction(function () use ($organization, $plan, $data, $paymentMethod): array {
            $lockedOrganization = Organization::query()->lockForUpdate()->findOrFail($organization->id);

            if ($lockedOrganization->subscriptions()->where('status', 'pending')->exists()) {
                return ['kind' => 'blocked'];
            }

            if ((float) $plan->price <= 0) {
                $lockedOrganization->subscriptions()->whereIn('status', ['active', 'trialing'])
                    ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                $lockedOrganization->subscriptions()->create([
                    'plan_id' => $plan->id,
                    'status' => 'active',
                    'started_at' => now(),
                ]);

                return ['kind' => 'free'];
            }

            $subscription = OrganizationSubscription::query()->create([
                'organization_id' => $lockedOrganization->id,
                'plan_id' => $plan->id,
                'status' => 'pending',
            ]);

            $payment = BillingPayment::query()->create([
                'organization_id' => $lockedOrganization->id,
                'subscription_id' => $subscription->id,
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'method' => $paymentMethod,
                'reference' => $paymentMethod === 'manual_bank_transfer' ? ($data['reference'] ?? null) : null,
                'status' => 'pending',
                'customer_note' => $data['customer_note'] ?? null,
            ]);

            return ['kind' => 'payment', 'payment' => $payment];
        }, 3);

        if ($result['kind'] === 'blocked') {
            return back()->with('error', 'You already have a pending subscription request. Complete or wait for that payment before starting another.');
        }

        if ($result['kind'] === 'free') {
            return redirect()->route('workspace.billing.index')->with('success', 'Your Free plan is now active.');
        }

        /** @var BillingPayment $payment */
        $payment = $result['payment'];

        if ($paymentMethod === 'manual_bank_transfer') {
            return redirect()->route('workspace.billing.index')->with('success', 'Manual transfer request created. A platform administrator must verify the transfer before the plan activates.');
        }

        try {
            // Persist the merchant transaction ID before calling ABA so an ambiguous
            // network timeout can still be reconciled against the local invoice.
            $tranId = $payWay->createTransactionId();
            $payment->update(['gateway_transaction_id' => $tranId]);
            $qr = $payWay->createSubscriptionQr($payment, $plan, $request->user(), $tranId);
            $payment->update([
                'gateway_transaction_id' => $qr['transaction_id'],
                'gateway_qr_string' => $qr['qr_string'],
                'gateway_qr_image' => $qr['qr_image'],
                'gateway_deeplink' => $qr['deeplink'],
                'gateway_checkout_url' => $qr['checkout_qr_url'],
                'gateway_expires_at' => $qr['expires_at'],
            ]);

            return redirect()->route('workspace.billing.payments.show', $payment);
        } catch (Throwable $exception) {
            app(SubscriptionPaymentActivator::class)->failPendingPayment($payment);
            Log::error('ABA PayWay subscription QR creation failed.', [
                'billing_payment_id' => $payment->id,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()->route('workspace.billing.index')->with('error', 'ABA PayWay could not create the payment QR. Check your PayWay sandbox configuration and try again.');
        }
    }

    public function show(Request $request, BillingPayment $payment): View
    {
        $organization = $request->attributes->get('currentOrganization');
        abort_unless($payment->organization_id === $organization->id && $payment->method === 'aba_payway_khqr', 404);

        if ($payment->status === 'paid') {
            return redirect()->route('workspace.billing.index')->with('success', 'This payment has already been confirmed and your subscription is active.');
        }

        if (in_array($payment->status, ['failed', 'expired', 'rejected'], true)) {
            return redirect()->route('workspace.billing.index')->with('error', 'This payment is no longer active. Please start a new subscription payment.');
        }

        abort_unless($payment->gateway_qr_string && $payment->gateway_qr_image, 404);

        $qrImage = str_starts_with($payment->gateway_qr_image, 'data:image/')
            ? $payment->gateway_qr_image
            : 'data:image/png;base64,'.$payment->gateway_qr_image;

        return view('workspace.billing.checkout', compact('payment', 'qrImage'));
    }

    public function check(
        Request $request,
        BillingPayment $payment,
        PayWayGateway $payWay,
        SubscriptionPaymentActivator $activator,
    ): JsonResponse {
        $organization = $request->attributes->get('currentOrganization');
        abort_unless($payment->organization_id === $organization->id && $payment->method === 'aba_payway_khqr', 404);

        $payment->refresh();
        if ($payment->status !== 'pending') {
            return response()->json(['status' => $payment->status]);
        }

        try {
            $gatewayData = $payWay->checkTransaction((string) $payment->gateway_transaction_id);
            $activated = $activator->activateFromVerifiedResponse($payment, $gatewayData);

            if (! $activated && $payment->gateway_expires_at && now()->greaterThanOrEqualTo($payment->gateway_expires_at)) {
                $activator->expirePendingPayment($payment);
            }

            $payment->refresh();
            return response()->json([
                'status' => $payment->status,
                'message' => $payment->status === 'paid'
                    ? 'Payment confirmed. Your subscription is active.'
                    : ($payment->status === 'expired' ? 'This QR code has expired. Please start a new payment.' : 'Payment is still waiting for confirmation.'),
            ]);
        } catch (Throwable $exception) {
            Log::warning('ABA PayWay status check failed.', [
                'billing_payment_id' => $payment->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => 'pending',
                'message' => 'Payment status could not be checked right now. Please try again.',
            ], 503);
        }
    }
}
