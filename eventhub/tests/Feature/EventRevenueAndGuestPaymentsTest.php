<?php

use App\Models\Event;
use App\Models\EventExpense;
use App\Models\EventPayment;
use App\Models\EventRefund;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function patch08Organization(User $owner, string $name = 'Patch 08 Finance Org', string $role = 'owner'): Organization
{
    $organization = Organization::create([
        'owner_id' => $owner->id,
        'name' => $name,
        'slug' => Str::slug($name).'-'.$owner->id,
        'status' => 'active',
    ]);
    $organization->users()->attach($owner->id, ['role' => $role, 'status' => 'active', 'joined_at' => now()]);
    $free = SubscriptionPlan::firstOrCreate(['code' => 'free'], [
        'name' => 'Free', 'price' => 0, 'currency' => 'USD', 'billing_interval' => 'monthly',
        'max_events' => 3, 'max_members' => 2, 'is_active' => true, 'sort_order' => 1,
    ]);
    $organization->subscriptions()->create(['plan_id' => $free->id, 'status' => 'active', 'started_at' => now()]);
    return $organization;
}

function patch08Event(Organization $organization, User $owner, array $attributes = []): Event
{
    return Event::create(array_merge([
        'user_id' => $owner->id,
        'organization_id' => $organization->id,
        'title' => 'Event Revenue Workshop',
        'slug' => 'event-revenue-workshop-'.$organization->id,
        'description' => 'A paid workshop for event-finance testing.',
        'venue' => 'Phnom Penh',
        'starts_at' => now()->addDays(10),
        'capacity' => 60,
        'ticket_price' => 25,
        'ticket_currency' => 'USD',
        'status' => 'published',
    ], $attributes));
}

function patch08Registration(Event $event, array $attributes = []): Registration
{
    return Registration::create(array_merge([
        'event_id' => $event->id,
        'full_name' => 'Dara Sok',
        'email' => 'dara-'.Str::lower(Str::random(6)).'@example.test',
        'ticket_code' => 'EH-'.Str::upper(Str::random(14)),
        'status' => 'registered',
        'ticket_amount' => 25,
        'ticket_currency' => 'USD',
        'payment_status' => 'unpaid',
    ], $attributes));
}

it('shows revenue only for the active organization and separates USD from KHR', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $orgA = patch08Organization($ownerA, 'Finance Organization Alpha');
    $orgB = patch08Organization($ownerB, 'Finance Organization Beta');
    $eventA = patch08Event($orgA, $ownerA, ['title' => 'Alpha Paid Event', 'slug' => 'alpha-paid-event', 'ticket_currency' => 'USD']);
    $eventB = patch08Event($orgB, $ownerB, ['title' => 'Beta Private Event', 'slug' => 'beta-private-event']);
    $guestA = patch08Registration($eventA, ['full_name' => 'Alpha Guest', 'payment_status' => 'paid']);
    patch08Registration($eventB, ['full_name' => 'Beta Guest', 'payment_status' => 'paid']);

    EventPayment::create([
        'organization_id' => $orgA->id, 'event_id' => $eventA->id, 'registration_id' => $guestA->id,
        'amount' => 25, 'currency' => 'USD', 'method' => 'cash', 'status' => 'paid', 'paid_at' => now(),
    ]);

    $this->actingAs($ownerA)->withSession(['active_organization_id' => $orgA->id])
        ->get(route('workspace.revenue.index'))
        ->assertOk()
        ->assertSee('Event income &amp; financials', false)
        ->assertSee('Alpha Paid Event')
        ->assertSee('Alpha Guest')
        ->assertDontSee('Beta Private Event')
        ->assertDontSee('Beta Guest')
        ->assertSee('USD')
        ->assertSee('KHR');
});

it('records partial guest payments and updates the registration payment status', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Partial Payment Organization');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.revenue.guests.payments.store', $guest->id), [
            'amount' => 10,
            'method' => 'cash',
            'reference' => 'CASH-001',
            'note' => 'First partial payment',
        ])
        ->assertRedirect(route('workspace.revenue.guests.show', $guest->id));

    expect($guest->fresh()->payment_status)->toBe('partially_paid');
    expect((float) $guest->payments()->where('status', 'paid')->sum('amount'))->toBe(10.0);

    $this->post(route('workspace.revenue.guests.payments.store', $guest->id), [
        'amount' => 15,
        'method' => 'bank_transfer',
        'reference' => 'BANK-002',
    ])->assertRedirect();

    expect($guest->fresh()->payment_status)->toBe('paid');
    expect((float) $guest->payments()->where('status', 'paid')->sum('amount'))->toBe(25.0);
});

it('rejects guest payments that exceed the remaining ticket amount', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Overpayment Organization');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.revenue.guests.payments.store', $guest->id), [
            'amount' => 30, 'method' => 'cash',
        ])->assertSessionHasErrors('amount');

    expect($guest->payments()->count())->toBe(0);
});

it('records refunds separately and calculates net ticket income', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Refund Ledger Organization');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event, ['payment_status' => 'paid']);
    $payment = EventPayment::create([
        'organization_id' => $organization->id, 'event_id' => $event->id, 'registration_id' => $guest->id,
        'amount' => 25, 'currency' => 'USD', 'method' => 'cash', 'status' => 'paid', 'paid_at' => now(),
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.revenue.payments.refunds.store', $payment->id), [
            'amount' => 5, 'reason' => 'Guest returned one workshop material pack', 'reference' => 'REF-001',
        ])->assertRedirect(route('workspace.revenue.guests.show', $guest->id));

    expect((float) $guest->refunds()->where('status', 'processed')->sum('amount'))->toBe(5.0);
    expect($guest->fresh()->payment_status)->toBe('partially_refunded');
    $this->assertDatabaseHas('event_refunds', ['event_payment_id' => $payment->id, 'amount' => 5, 'status' => 'processed']);
});

it('records event expenses and keeps KHR and USD values in separate ledgers', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Expense Ledger Organization');
    $usdEvent = patch08Event($organization, $owner, ['title' => 'USD Event', 'slug' => 'usd-event', 'ticket_currency' => 'USD']);
    $khrEvent = patch08Event($organization, $owner, ['title' => 'KHR Event', 'slug' => 'khr-event', 'ticket_currency' => 'KHR']);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.revenue.expenses.store'), [
            'event_id' => $usdEvent->id, 'description' => 'Venue rental', 'category' => 'venue',
            'amount' => 50, 'incurred_at' => now()->toDateTimeString(),
        ])->assertRedirect();

    $this->post(route('workspace.revenue.expenses.store'), [
        'event_id' => $khrEvent->id, 'description' => 'Catering', 'category' => 'catering',
        'amount' => 100000, 'incurred_at' => now()->toDateTimeString(),
    ])->assertRedirect();

    $this->assertDatabaseHas('event_expenses', ['event_id' => $usdEvent->id, 'amount' => 50, 'currency' => 'USD']);
    $this->assertDatabaseHas('event_expenses', ['event_id' => $khrEvent->id, 'amount' => 100000, 'currency' => 'KHR']);
});

it('blocks manual collections while an ABA QR is still pending to reduce double collection risk', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Pending ABA Guard Organization');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event, ['payment_status' => 'pending']);
    EventPayment::create([
        'organization_id' => $organization->id, 'event_id' => $event->id, 'registration_id' => $guest->id,
        'amount' => 25, 'currency' => 'USD', 'method' => 'aba_payway_khqr', 'status' => 'pending',
        'gateway_transaction_id' => 'PENDINGABA0000000001', 'gateway_expires_at' => now()->addMinutes(5),
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.revenue.guests.payments.store', $guest->id), [
            'amount' => 25, 'method' => 'cash',
        ])->assertSessionHasErrors('amount');

    expect($guest->payments()->where('status', 'paid')->count())->toBe(0);
});

it('does not allow an unpaid guest to check in', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Check In Payment Guard');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event, ['payment_status' => 'pending']);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.registrations.check-in'), ['ticket_code' => $guest->ticket_code])
        ->assertSessionHas('error');

    expect($guest->fresh()->status)->toBe('registered');
});

it('creates a guest ABA KHQR request for a paid event and keeps it pending until verified', function () {
    config([
        'payway.merchant_id' => 'TESTMERCHANT',
        'payway.api_key' => 'test-only-api-key',
        'payway.base_url' => 'https://checkout-sandbox.payway.com.kh',
        'payway.callback_url' => 'https://eventhub.example.test/payments/aba-payway/callback',
        'payway.lifetime_minutes' => 10,
    ]);
    Http::fake([
        'checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr' => Http::response([
            'qrString' => '000201010212EVENTTICKETQR',
            'qrImage' => 'data:image/png;base64,VEVTVA==',
            'abapay_deeplink' => 'abamobilebank://test',
            'status' => ['code' => '0', 'message' => 'Success.'],
        ], 200),
    ]);

    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Paid Event Checkout Organization');
    $event = patch08Event($organization, $owner, ['ticket_price' => 12.50, 'ticket_currency' => 'USD']);

    $this->post(route('registrations.store', $event->slug), [
        'full_name' => 'Paid Event Guest', 'email' => 'paid-event-guest@example.test', 'phone' => '012345678', 'terms' => '1',
    ])->assertRedirect();

    $registration = Registration::query()->where('email', 'paid-event-guest@example.test')->firstOrFail();
    $payment = EventPayment::query()->where('registration_id', $registration->id)->firstOrFail();

    expect($registration->payment_status)->toBe('pending')
        ->and((float) $registration->ticket_amount)->toBe(12.5)
        ->and($payment->status)->toBe('pending')
        ->and($payment->gateway_qr_string)->toBe('000201010212EVENTTICKETQR');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payments/generate-qr')
        && ($request['payment_option'] ?? null) === 'abapay_khqr'
        && ($request['currency'] ?? null) === 'USD'
        && isset($request['hash']));
});

it('rejects a guest payment verification when ABA reports a different amount', function () {
    $owner = User::factory()->create();
    $organization = patch08Organization($owner, 'Amount Verification Organization');
    $event = patch08Event($organization, $owner);
    $guest = patch08Registration($event);
    $payment = EventPayment::create([
        'organization_id' => $organization->id, 'event_id' => $event->id, 'registration_id' => $guest->id,
        'amount' => 25, 'currency' => 'USD', 'method' => 'aba_payway_khqr', 'status' => 'pending',
        'gateway_transaction_id' => 'PATCH08VERIFY000001', 'gateway_expires_at' => now()->addMinutes(10),
    ]);

    expect(fn () => app(\App\Services\EventTicketPaymentActivator::class)->activateFromVerifiedResponse($payment, [
        'payment_status' => 'APPROVED', 'payment_status_code' => 0,
        'payment_amount' => 24, 'payment_currency' => 'USD',
    ]))->toThrow(\RuntimeException::class);

    expect($payment->fresh()->status)->toBe('pending');
    expect($guest->fresh()->payment_status)->toBe('unpaid');
});

it('does not show another organization guest financial details', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $orgA = patch08Organization($ownerA, 'Guest Privacy Alpha');
    $orgB = patch08Organization($ownerB, 'Guest Privacy Beta');
    $eventB = patch08Event($orgB, $ownerB, ['title' => 'Private Beta Event', 'slug' => 'private-beta-event']);
    $guestB = patch08Registration($eventB, ['full_name' => 'Private Beta Guest']);

    $this->actingAs($ownerA)->withSession(['active_organization_id' => $orgA->id])
        ->get(route('workspace.revenue.guests.show', $guestB->id))
        ->assertNotFound();
});
