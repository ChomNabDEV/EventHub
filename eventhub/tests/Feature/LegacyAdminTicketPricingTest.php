<?php

use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function legacyPricingAdmin(): array
{
    $admin = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
    $organization = Organization::create([
        'owner_id' => $admin->id,
        'name' => 'Legacy Admin Organization',
        'slug' => 'legacy-admin-organization-'.$admin->id,
        'status' => 'active',
    ]);

    return [$admin, $organization];
}

function legacyPricingEventPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Paid Legacy Admin Event',
        'summary' => 'A paid event created from the legacy admin area.',
        'description' => 'Event details for a paid ticket test.',
        'venue' => 'Phnom Penh',
        'address' => 'Cambodia',
        'starts_at' => now()->addDays(14)->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(14)->addHours(3)->format('Y-m-d H:i:s'),
        'capacity' => 100,
        'ticket_price' => '15.50',
        'ticket_currency' => 'USD',
        'status' => 'published',
    ], $overrides);
}

it('shows ticket price and currency fields in the legacy admin event form', function () {
    [$admin] = legacyPricingAdmin();

    $this->actingAs($admin)
        ->get(route('admin.events.create'))
        ->assertOk()
        ->assertSee('name="ticket_price"', false)
        ->assertSee('name="ticket_currency"', false);
});

it('saves the ticket price and currency when a legacy admin creates an event', function () {
    [$admin] = legacyPricingAdmin();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), legacyPricingEventPayload())
        ->assertRedirect(route('admin.events.index'));

    $event = Event::query()->where('slug', 'paid-legacy-admin-event')->firstOrFail();

    expect((float) $event->ticket_price)->toBe(15.5)
        ->and($event->ticket_currency)->toBe('USD');
});

it('updates ticket price from the legacy admin edit form', function () {
    [$admin, $organization] = legacyPricingAdmin();
    $event = Event::create([
        'user_id' => $admin->id,
        'organization_id' => $organization->id,
        'title' => 'Existing Legacy Event',
        'slug' => 'existing-legacy-event',
        'description' => 'Existing event for edit test.',
        'venue' => 'Phnom Penh',
        'starts_at' => now()->addDays(20),
        'capacity' => 100,
        'ticket_price' => 0,
        'ticket_currency' => 'USD',
        'status' => 'published',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), legacyPricingEventPayload([
            'title' => 'Existing Legacy Event Updated',
            'ticket_price' => '25.00',
        ]))
        ->assertRedirect(route('admin.events.index'));

    expect((float) $event->fresh()->ticket_price)->toBe(25.0);
});

it('rejects fractional KHR ticket prices from the legacy admin form', function () {
    [$admin] = legacyPricingAdmin();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), legacyPricingEventPayload([
            'ticket_price' => '150.50',
            'ticket_currency' => 'KHR',
        ]))
        ->assertSessionHasErrors('ticket_price');
});
