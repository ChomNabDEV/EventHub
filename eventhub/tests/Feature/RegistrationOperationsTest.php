<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeEventHubOperationsEvent(array $attributes = []): Event
{
    $admin = User::factory()->create(['is_admin' => true]);

    return Event::create(array_merge([
        'user_id' => $admin->id,
        'title' => 'Khmer Tech Community Night',
        'slug' => 'khmer-tech-community-night',
        'summary' => 'A community networking event.',
        'description' => 'Meet the local technology community.',
        'venue' => 'Phnom Penh, Cambodia',
        'address' => 'Phnom Penh, Cambodia',
        'starts_at' => now()->addDays(7),
        'ends_at' => now()->addDays(7)->addHours(3),
        'capacity' => 100,
        'status' => 'published',
    ], $attributes));
}

function makeEventHubOperationsRegistration(Event $event, array $attributes = []): Registration
{
    return Registration::create(array_merge([
        'event_id' => $event->id,
        'full_name' => 'Sokha Chan',
        'email' => 'sokha@example.test',
        'phone' => '012345678',
        'ticket_code' => 'EH-ABCDEFGHIJKLMN',
        'status' => 'registered',
    ], $attributes));
}

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($this->admin);
});

it('shows registration operations with attendee records and theme controls', function () {
    $event = makeEventHubOperationsEvent();
    $registration = makeEventHubOperationsRegistration($event);

    $this->get(route('admin.registrations.index'))
        ->assertOk()
        ->assertSee('Registration management')
        ->assertSee($registration->full_name)
        ->assertSee($registration->ticket_code)
        ->assertSee('data-theme-toggle');
});

it('checks a valid ticket in exactly once', function () {
    $event = makeEventHubOperationsEvent();
    $registration = makeEventHubOperationsRegistration($event);

    $this->postJson(route('admin.registrations.check-in'), [
        'ticket_code' => $registration->ticket_code,
        'event_id' => $event->id,
    ])->assertOk()->assertJsonPath('code', 'checked_in')->assertJsonPath('attendee', 'Sokha Chan');

    expect($registration->fresh()->status)->toBe('checked_in');
    expect($registration->fresh()->checked_in_at)->not->toBeNull();

    $this->postJson(route('admin.registrations.check-in'), [
        'ticket_code' => $registration->ticket_code,
        'event_id' => $event->id,
    ])->assertOk()->assertJsonPath('code', 'already_checked_in');
});

it('does not accept a ticket when an event scope does not match', function () {
    $event = makeEventHubOperationsEvent();
    $otherEvent = makeEventHubOperationsEvent([
        'title' => 'Another Community Event',
        'slug' => 'another-community-event',
    ]);
    $registration = makeEventHubOperationsRegistration($event);

    $this->postJson(route('admin.registrations.check-in'), [
        'ticket_code' => $registration->ticket_code,
        'event_id' => $otherEvent->id,
    ])->assertNotFound()->assertJsonPath('code', 'not_found');

    expect($registration->fresh()->status)->toBe('registered');
});

it('rejects cancelled registrations during check-in', function () {
    $event = makeEventHubOperationsEvent();
    $registration = makeEventHubOperationsRegistration($event, ['status' => 'cancelled']);

    $this->postJson(route('admin.registrations.check-in'), [
        'ticket_code' => $registration->ticket_code,
        'event_id' => $event->id,
    ])->assertUnprocessable()->assertJsonPath('code', 'registration_cancelled');
});

it('allows an organizer to cancel a registration that has not checked in', function () {
    $event = makeEventHubOperationsEvent();
    $registration = makeEventHubOperationsRegistration($event);

    $this->patch(route('admin.registrations.cancel', $registration))
        ->assertRedirect();

    expect($registration->fresh()->status)->toBe('cancelled');
});

it('prevents cancelling an attendee who has already checked in', function () {
    $event = makeEventHubOperationsEvent();
    $registration = makeEventHubOperationsRegistration($event, [
        'status' => 'checked_in',
        'checked_in_at' => now(),
    ]);

    $this->patch(route('admin.registrations.cancel', $registration))
        ->assertSessionHas('error');

    expect($registration->fresh()->status)->toBe('checked_in');
});

it('exports filtered registration data as a csv download', function () {
    $event = makeEventHubOperationsEvent();
    makeEventHubOperationsRegistration($event);

    $this->get(route('admin.registrations.export', ['event_id' => $event->id]))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('cache-control', 'no-store, private');
});

it('requires administrator access to registration operations', function () {
    auth()->logout();

    $this->get(route('admin.registrations.index'))
        ->assertRedirect(route('admin.login'));
});
