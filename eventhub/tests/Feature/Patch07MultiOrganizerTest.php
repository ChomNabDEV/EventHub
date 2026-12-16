<?php

use App\Models\BillingPayment;
use App\Models\Event;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function patch07Organization(User $owner, string $name = 'Test Organization', string $role = 'owner'): Organization
{
    $organization = Organization::create([
        'owner_id' => $owner->id,
        'name' => $name,
        'slug' => \Illuminate\Support\Str::slug($name).'-'.$owner->id,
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

function patch07Event(Organization $organization, User $creator, string $title = 'Organization Event'): Event
{
    return Event::create([
        'user_id' => $creator->id,
        'organization_id' => $organization->id,
        'title' => $title,
        'slug' => \Illuminate\Support\Str::slug($title).'-'.$organization->id,
        'description' => 'A sample organization event.',
        'venue' => 'Phnom Penh',
        'starts_at' => now()->addDays(5),
        'capacity' => 40,
        'status' => 'published',
    ]);
}

it('allows a new organizer to register and creates an isolated free workspace', function () {
    $this->post(route('organizer.register.store'), [
        'name' => 'Dara Chhim',
        'organization_name' => 'Mekong Community Events',
        'email' => 'dara@example.test',
        'password' => 'very-strong-password-123',
        'password_confirmation' => 'very-strong-password-123',
        'terms' => '1',
    ])->assertRedirect(route('workspace.dashboard'));

    $user = User::where('email', 'dara@example.test')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('organizations', ['name' => 'Mekong Community Events', 'owner_id' => $user->id]);
    expect($user->organizations()->first()->pivot->role)->toBe('owner');
});

it('only lists events belonging to the active organization', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $orgA = patch07Organization($ownerA, 'Organization Alpha');
    $orgB = patch07Organization($ownerB, 'Organization Beta');
    patch07Event($orgA, $ownerA, 'Alpha Private Event');
    patch07Event($orgB, $ownerB, 'Beta Private Event');

    $this->actingAs($ownerA)->withSession(['active_organization_id' => $orgA->id])
        ->get(route('workspace.events.index'))
        ->assertOk()
        ->assertSee('Alpha Private Event')
        ->assertDontSee('Beta Private Event');
});

it('blocks viewer role from creating an event', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $organization = patch07Organization($owner, 'Viewer Test Org');
    $organization->users()->attach($viewer->id, ['role' => 'viewer', 'status' => 'active', 'joined_at' => now()]);

    $this->actingAs($viewer)->withSession(['active_organization_id' => $organization->id])
        ->get(route('workspace.events.create'))
        ->assertForbidden();
});

it('keeps the current plan active while a paid upgrade awaits manual approval', function () {
    $owner = User::factory()->create();
    $organization = patch07Organization($owner, 'Billing Test Org');
    $business = SubscriptionPlan::create([
        'code' => 'business-test', 'name' => 'Business Test', 'price' => 29, 'currency' => 'USD',
        'billing_interval' => 'monthly', 'max_events' => 50, 'max_members' => 20, 'is_active' => true,
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.billing.request-plan'), ['plan_id' => $business->id, 'reference' => 'BANK-REF-123'])
        ->assertRedirect();

    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $business->id, 'status' => 'pending']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'status' => 'active']);
    $this->assertDatabaseHas('billing_payments', ['organization_id' => $organization->id, 'reference' => 'BANK-REF-123', 'status' => 'pending']);
});

it('restricts the platform console to super administrators', function () {
    $ordinaryUser = User::factory()->create(['is_admin' => false, 'is_super_admin' => false]);
    $this->actingAs($ordinaryUser)->get(route('platform.dashboard'))->assertForbidden();

    $platformOwner = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
    $this->actingAs($platformOwner)->get(route('platform.dashboard'))->assertOk();
});

it('hides an organization\'s events from the public after the organization is suspended', function () {
    $owner = User::factory()->create();
    $organization = patch07Organization($owner, 'Suspended Organization');
    $event = patch07Event($organization, $owner, 'Suspended Public Event');
    $organization->update(['status' => 'suspended']);

    $this->get(route('events.show', $event->slug))->assertNotFound();
});

it('scopes attendee search and check-in to the active organization', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $staff = User::factory()->create();
    $orgA = patch07Organization($ownerA, 'Attendee Alpha');
    $orgB = patch07Organization($ownerB, 'Attendee Beta');
    $orgA->users()->attach($staff->id, ['role' => 'staff', 'status' => 'active', 'joined_at' => now()]);
    $eventA = patch07Event($orgA, $ownerA, 'Alpha Attendee Event');
    $eventB = patch07Event($orgB, $ownerB, 'Beta Attendee Event');

    $registrationA = \App\Models\Registration::create([
        'event_id' => $eventA->id, 'full_name' => 'Alpha Guest', 'email' => 'alpha-guest@example.test',
        'ticket_code' => 'EH-ALPHA-ATTENDEE', 'status' => 'registered',
    ]);
    \App\Models\Registration::create([
        'event_id' => $eventB->id, 'full_name' => 'Beta Guest', 'email' => 'beta-guest@example.test',
        'ticket_code' => 'EH-BETA-ATTENDEE', 'status' => 'registered',
    ]);

    $this->actingAs($staff)->withSession(['active_organization_id' => $orgA->id])
        ->get(route('workspace.registrations.index'))
        ->assertOk()->assertSee('Alpha Guest')->assertDontSee('Beta Guest');

    $this->post(route('workspace.registrations.check-in'), ['ticket_code' => 'EH-BETA-ATTENDEE'])
        ->assertSessionHasErrors('ticket_code');
    $this->post(route('workspace.registrations.check-in'), ['ticket_code' => 'EH-ALPHA-ATTENDEE'])
        ->assertRedirect()->assertSessionHas('success');

    expect($registrationA->fresh()->status)->toBe('checked_in');
});

it('shows organization-only analytics for the selected date window', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $orgA = patch07Organization($ownerA, 'Analytics Alpha');
    $orgB = patch07Organization($ownerB, 'Analytics Beta');
    $eventA = patch07Event($orgA, $ownerA, 'Alpha Analytics Event');
    $eventB = patch07Event($orgB, $ownerB, 'Beta Analytics Event');

    \App\Models\Registration::create([
        'event_id' => $eventA->id, 'full_name' => 'Alpha Report Guest', 'email' => 'alpha-report@example.test',
        'ticket_code' => 'EH-ALPHA-REPORT', 'status' => 'registered',
    ]);
    \App\Models\Registration::create([
        'event_id' => $eventB->id, 'full_name' => 'Beta Report Guest', 'email' => 'beta-report@example.test',
        'ticket_code' => 'EH-BETA-REPORT', 'status' => 'registered',
    ]);

    $this->actingAs($ownerA)->withSession(['active_organization_id' => $orgA->id])
        ->get(route('workspace.analytics.index'))
        ->assertOk()->assertSee('Alpha Analytics Event')->assertDontSee('Beta Analytics Event');
});


it('activates a paid plan only after a super administrator approves its payment', function () {
    $owner = User::factory()->create();
    $organization = patch07Organization($owner, 'Approval Test Org');
    $business = SubscriptionPlan::create([
        'code' => 'business-approval', 'name' => 'Business Approval', 'price' => 29, 'currency' => 'USD',
        'billing_interval' => 'monthly', 'max_events' => 50, 'max_members' => 20, 'is_active' => true,
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.billing.request-plan'), ['plan_id' => $business->id, 'reference' => 'VERIFY-APPROVAL'])
        ->assertRedirect();

    $payment = BillingPayment::query()->where('organization_id', $organization->id)->firstOrFail();
    $platformOwner = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);

    $this->actingAs($platformOwner)->patch(route('platform.payments.approve', $payment), ['admin_note' => 'Transfer independently verified.'])
        ->assertRedirect();

    $this->assertDatabaseHas('billing_payments', ['id' => $payment->id, 'status' => 'paid']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $business->id, 'status' => 'active']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => SubscriptionPlan::where('code', 'free')->value('id'), 'status' => 'cancelled']);
});

it('keeps the current plan active when a requested paid upgrade is rejected', function () {
    $owner = User::factory()->create();
    $organization = patch07Organization($owner, 'Rejection Test Org');
    $freePlanId = SubscriptionPlan::where('code', 'free')->value('id');
    $starter = SubscriptionPlan::create([
        'code' => 'starter-rejection', 'name' => 'Starter Rejection', 'price' => 9, 'currency' => 'USD',
        'billing_interval' => 'monthly', 'max_events' => 10, 'max_members' => 5, 'is_active' => true,
    ]);

    $this->actingAs($owner)->withSession(['active_organization_id' => $organization->id])
        ->post(route('workspace.billing.request-plan'), ['plan_id' => $starter->id, 'reference' => 'VERIFY-REJECTION'])
        ->assertRedirect();

    $payment = BillingPayment::query()->where('organization_id', $organization->id)->firstOrFail();
    $platformOwner = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);

    $this->actingAs($platformOwner)->patch(route('platform.payments.reject', $payment), ['admin_note' => 'Reference not found.'])
        ->assertRedirect();

    $this->assertDatabaseHas('billing_payments', ['id' => $payment->id, 'status' => 'rejected']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $freePlanId, 'status' => 'active']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $starter->id, 'status' => 'rejected']);
});

it('expires an ended paid subscription and returns the organization to Free', function () {
    $owner = User::factory()->create();
    $organization = patch07Organization($owner, 'Expiry Test Org');
    $freePlan = SubscriptionPlan::where('code', 'free')->firstOrFail();
    $paidPlan = SubscriptionPlan::create([
        'code' => 'expiry-test', 'name' => 'Expiry Test', 'price' => 9, 'currency' => 'USD',
        'billing_interval' => 'monthly', 'max_events' => 10, 'max_members' => 5, 'is_active' => true,
    ]);
    $organization->subscriptions()->where('status', 'active')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    $organization->subscriptions()->create([
        'plan_id' => $paidPlan->id, 'status' => 'active', 'started_at' => now()->subMonths(2), 'ends_at' => now()->subDay(),
    ]);

    $this->artisan('subscriptions:expire')->assertSuccessful();

    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $paidPlan->id, 'status' => 'expired']);
    $this->assertDatabaseHas('organization_subscriptions', ['organization_id' => $organization->id, 'plan_id' => $freePlan->id, 'status' => 'active']);
});
