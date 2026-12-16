<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BillingPayment;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $allowedStatuses = ['pending', 'paid', 'rejected', 'failed', 'expired'];
        $payments = BillingPayment::query()
            ->with(['organization:id,name', 'subscription.plan:id,name', 'recorder:id,name'])
            ->when(in_array($request->query('status'), $allowedStatuses, true), fn ($query) => $query->where('status', $request->query('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.payments.index', [
            'payments' => $payments,
            'status' => (string) $request->query('status', ''),
        ]);
    }

    public function approve(Request $request, BillingPayment $payment): RedirectResponse
    {
        abort_unless($payment->method === 'manual_bank_transfer', 403, 'ABA PayWay payments are verified automatically and cannot be manually approved.');
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($payment, $data, $request): void {
            $payment = BillingPayment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($payment->method === 'manual_bank_transfer' && $payment->status === 'pending', 409, 'Only pending manual transfers can be approved here.');

            $subscription = $payment->subscription;
            abort_unless($subscription && $subscription->status === 'pending', 409, 'The associated subscription request is no longer pending.');

            $organization = Organization::query()->lockForUpdate()->findOrFail($subscription->organization_id);
            $now = now();
            $organization->subscriptions()->whereIn('status', ['active', 'trialing'])
                ->where('id', '!=', $subscription->id)
                ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

            $payment->update([
                'status' => 'paid',
                'paid_at' => $now,
                'recorded_by' => $request->user()->id,
                'admin_note' => $data['admin_note'] ?? null,
            ]);
            $subscription->update(['status' => 'active', 'started_at' => $now, 'ends_at' => $now->copy()->addMonth()]);
        }, 3);

        return back()->with('success', 'Manual payment marked as paid and subscription activated. Independently verify the bank transfer before approval.');
    }

    public function reject(Request $request, BillingPayment $payment): RedirectResponse
    {
        abort_unless($payment->method === 'manual_bank_transfer', 403, 'ABA PayWay payment status is managed by verified gateway responses.');
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($payment, $data, $request): void {
            $payment = BillingPayment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($payment->method === 'manual_bank_transfer' && $payment->status === 'pending', 409, 'Only pending manual transfers can be rejected here.');
            $payment->update([
                'status' => 'rejected',
                'recorded_by' => $request->user()->id,
                'admin_note' => $data['admin_note'] ?? null,
            ]);
            $payment->subscription?->update(['status' => 'rejected']);
        }, 3);

        return back()->with('success', 'Manual payment request rejected.');
    }
}
