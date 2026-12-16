<?php

use App\Models\BillingPayment;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function paywayTestOrganization(User $owner, string $name = 'PayWay Test Organization'): Organization
{
    $organization = Organization::create([
        'owner_id' => $owner->id,
        'name' => $name,
        'slug' => Str::slug($name).'-'.$owner->id,
        'status' => 'active',
    ]);
    $organization->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
    $free = SubscriptionPlan::firstOrCreate(['code' => 'free'], [
        'name' => 'Free', 'price' => 0, 'currency' => 'USD', 'billing_interval' => 'monthly',
        'max_events' => 3, 'max_members' => 2, 'is_active' => true, 'sort_order' => 1,
    ]);
    $organization->subscriptions()->create(['plan_id' => $free->id, 'status' => 'active', 'started_at' => now()]);
    return $organization;
}

function paywayTestBusinessPlan(): SubscriptionPlan
{
    return SubscriptionPlan::create([
        'code' => 'payway-business-test', 'name' => 'Business Test', 'price' => 9.00,
        'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => 50,
        'max_members' => 20, 'is_active' => true,
    ]);
}

beforeEach(function (): void {
    config([
        'payway.merchant_id' => 'TESTMERCHANT',
        'payway.api_key' => 'test-api-key-not-real',
        'payway.base_url' => 'https://checkout-sandbox.payway.com.kh',
        'payway.callback_url' => 'https://events.example.test/payments/aba-payway/callback',
        'payway.lifetime_minutes' => 10,
    ]);
});

it('creates an ABA KHQR and leaves the paid plan pending until verification', function () {
    Http::fake([
        'checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr' => Http::response([
            'qrString' => '000201010212TESTQR',
            'qrImage' => 'data:image/png;base64,VEVTVA==',
            'abapay_deeplink' => 'abamobilebank://test',
            'status' => ['code' => '0', 'message' => 'Success.'],
        ], 200),
    ]);

    $owner = User::factory()->create();
    $organization = paywayTestOrganization($owner);
    $plan = paywayTestBusinessPlan();

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.billing.request-plan'), [
            'plan_id' => $plan->id,
            'payment_method' => 'aba_payway_khqr',
        ])
        ->assertRedirect();

    $payment = BillingPayment::query()->where('organization_id', $organization->id)->firstOrFail();
    expect($payment->method)->toBe('aba_payway_khqr')
        ->and($payment->status)->toBe('pending')
        ->and($payment->gateway_transaction_id)->not->toBeNull()
        ->and($payment->gateway_qr_string)->toBe('000201010212TESTQR');

    $this->assertDatabaseHas('organization_subscriptions', [
        'organization_id' => $organization->id,
        'plan_id' => $plan->id,
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('organization_subscriptions', [
        'organization_id' => $organization->id,
        'status' => 'active',
    ]);

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payments/generate-qr')
        && ($request['payment_option'] ?? null) === 'abapay_khqr'
        && isset($request['hash']));
});

it('activates a plan only after ABA check transaction confirms the exact amount and currency', function () {
    Http::fake([
        'checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2' => Http::response([
            'data' => [
                'transaction_id' => 'PAYWAYTEST000000001',
                'payment_status_code' => 0,
                'payment_status' => 'APPROVED',
                'payment_amount' => 9.00,
                'payment_currency' => 'USD',
                'apv' => '123456',
                'payment_type' => 'ABA Pay',
                'bank_ref' => 'BANKREFTEST',
            ],
            'status' => ['code' => '00', 'message' => 'Success!', 'tran_id' => 'PAYWAYTEST000000001'],
        ], 200),
    ]);

    $owner = User::factory()->create();
    $organization = paywayTestOrganization($owner, 'Verified Payment Organization');
    $plan = paywayTestBusinessPlan();
    $subscription = $organization->subscriptions()->create(['plan_id' => $plan->id, 'status' => 'pending']);
    $payment = BillingPayment::create([
        'organization_id' => $organization->id,
        'subscription_id' => $subscription->id,
        'amount' => 9.00,
        'currency' => 'USD',
        'method' => 'aba_payway_khqr',
        'status' => 'pending',
        'gateway_transaction_id' => 'PAYWAYTEST000000001',
        'gateway_expires_at' => now()->addMinutes(10),
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.billing.payments.check', $payment))
        ->assertOk()
        ->assertJson(['status' => 'paid']);

    $this->assertDatabaseHas('billing_payments', ['id' => $payment->id, 'status' => 'paid', 'gateway_apv' => '123456']);
    $this->assertDatabaseHas('organization_subscriptions', ['id' => $subscription->id, 'status' => 'active']);
    $this->assertDatabaseHas('organization_subscriptions', [
        'organization_id' => $organization->id,
        'plan_id' => SubscriptionPlan::where('code', 'free')->value('id'),
        'status' => 'cancelled',
    ]);
});

it('does not activate a subscription from callback status alone when ABA check still says pending', function () {
    Http::fake([
        'checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2' => Http::response([
            'data' => [
                'transaction_id' => 'PAYWAYTEST000000002',
                'payment_status_code' => 1,
                'payment_status' => 'PENDING',
                'payment_amount' => 9.00,
                'payment_currency' => 'USD',
            ],
            'status' => ['code' => '00', 'message' => 'Success!', 'tran_id' => 'PAYWAYTEST000000002'],
        ], 200),
    ]);

    $owner = User::factory()->create();
    $organization = paywayTestOrganization($owner, 'Callback Verification Organization');
    $plan = paywayTestBusinessPlan();
    $subscription = $organization->subscriptions()->create(['plan_id' => $plan->id, 'status' => 'pending']);
    $payment = BillingPayment::create([
        'organization_id' => $organization->id,
        'subscription_id' => $subscription->id,
        'amount' => 9.00,
        'currency' => 'USD',
        'method' => 'aba_payway_khqr',
        'status' => 'pending',
        'gateway_transaction_id' => 'PAYWAYTEST000000002',
        'gateway_expires_at' => now()->addMinutes(10),
    ]);

    $this->postJson(route('payments.aba-payway.callback'), [
        'tran_id' => $payment->gateway_transaction_id,
        'status' => '0',
        'apv' => '999999',
    ])->assertOk()->assertJson(['received' => true]);

    $this->assertDatabaseHas('billing_payments', ['id' => $payment->id, 'status' => 'pending']);
    $this->assertDatabaseHas('organization_subscriptions', ['id' => $subscription->id, 'status' => 'pending']);
});
