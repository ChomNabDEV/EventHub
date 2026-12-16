<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePublicEvent(array $attributes = []): Event
{
    $admin = User::factory()->create(['is_admin' => true]);

    return Event::create(array_merge([
        'user_id' => $admin->id,
        'title' => 'Cambodia Product Design Meetup',
        'slug' => 'cambodia-product-design-meetup',
        'summary' => 'Meet designers and product builders.',
        'description' => 'An evening for product design, practical ideas, and community connections.',
        'venue' => 'Phnom Penh Tech Hub',
        'address' => 'Phnom Penh, Cambodia',
        'starts_at' => now()->addDays(14),
        'ends_at' => now()->addDays(14)->addHours(3),
        'capacity' => 50,
        'status' => 'published',
    ], $attributes));
}

function submitPublicRegistration(Event $event, array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Sokha Chan',
        'email' => 'sokha@example.test',
        'phone' => '012345678',
        'terms' => '1',
    ], $overrides);
}

it('shows published upcoming events and hides drafts, cancelled, and past events', function () {
    makePublicEvent();
    makePublicEvent([
        'title' => 'Private Draft Event',
        'slug' => 'private-draft-event',
        'status' => 'draft',
    ]);
    makePublicEvent([
        'title' => 'Cancelled Community Event',
        'slug' => 'cancelled-community-event',
        'status' => 'cancelled',
    ]);
    makePublicEvent([
        'title' => 'Past Community Event',
        'slug' => 'past-community-event',
        'starts_at' => now()->subDays(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Cambodia Product Design Meetup')
        ->assertDontSee('Private Draft Event')
        ->assertDontSee('Cancelled Community Event')
        ->assertDontSee('Past Community Event');
});

it('allows visitors to search events by title and venue', function () {
    makePublicEvent();
    makePublicEvent([
        'title' => 'Digital Marketing Workshop',
        'slug' => 'digital-marketing-workshop',
        'venue' => 'Siem Reap Learning Center',
    ]);

    $this->get(route('events.index', ['q' => 'Siem Reap']))
        ->assertOk()
        ->assertSee('Digital Marketing Workshop')
        ->assertDontSee('Cambodia Product Design Meetup');
});

it('shows published event details but hides unpublished event pages', function () {
    $published = makePublicEvent();
    $draft = makePublicEvent([
        'title' => 'Unpublished Event',
        'slug' => 'unpublished-event',
        'status' => 'draft',
    ]);

    $this->get(route('events.show', $published->slug))
        ->assertOk()
        ->assertSee('Reserve my seat');

    $this->get(route('events.show', $draft->slug))->assertNotFound();
});

it('registers a visitor and creates a unique ticket', function () {
    $event = makePublicEvent();

    $response = $this->post(route('registrations.store', $event->slug), submitPublicRegistration($event));

    $registration = Registration::query()->firstOrFail();

    $response->assertRedirect(route('registrations.confirmation', $registration->ticket_code));
    expect($registration->ticket_code)->toMatch('/^EH-[A-Z0-9]{14}$/');
    expect($registration->email)->toBe('sokha@example.test');

    $this->assertDatabaseHas('registrations', [
        'event_id' => $event->id,
        'email' => 'sokha@example.test',
        'status' => 'registered',
    ]);

    $this->get(route('registrations.confirmation', $registration->ticket_code))
        ->assertOk()
        ->assertSee('Your seat is')
        ->assertSee($registration->ticket_code)
        ->assertSee('Sokha Chan');
});

it('normalizes email addresses and prevents duplicate registrations for one event', function () {
    $event = makePublicEvent();

    $this->post(route('registrations.store', $event->slug), submitPublicRegistration($event))
        ->assertRedirect();

    $this->post(route('registrations.store', $event->slug), submitPublicRegistration($event, [
        'full_name' => 'Another Person',
        'email' => 'SOKHA@EXAMPLE.TEST',
    ]))->assertSessionHasErrors('email');

    expect(Registration::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('does not accept registrations when event capacity is full', function () {
    $event = makePublicEvent(['capacity' => 1]);

    Registration::create([
        'event_id' => $event->id,
        'full_name' => 'First Attendee',
        'email' => 'first@example.test',
        'ticket_code' => 'EH-FIRSTATTENDEE01',
        'status' => 'registered',
    ]);

    $this->post(route('registrations.store', $event->slug), submitPublicRegistration($event))
        ->assertSessionHasErrors('registration');

    expect(Registration::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('does not accept registrations for past or unpublished events', function () {
    $pastEvent = makePublicEvent([
        'title' => 'Past Event',
        'slug' => 'past-event',
        'starts_at' => now()->subHour(),
    ]);

    $this->post(route('registrations.store', $pastEvent->slug), submitPublicRegistration($pastEvent))
        ->assertSessionHasErrors('registration');

    $draftEvent = makePublicEvent([
        'title' => 'Draft Event',
        'slug' => 'draft-event',
        'status' => 'draft',
    ]);

    $this->post(route('registrations.store', $draftEvent->slug), submitPublicRegistration($draftEvent))
        ->assertNotFound();
});

it('validates required participant information and terms acceptance', function () {
    $event = makePublicEvent();

    $this->post(route('registrations.store', $event->slug), [
        'full_name' => '',
        'email' => 'not-an-email',
    ])->assertSessionHasErrors(['full_name', 'email', 'terms']);

    expect(Registration::count())->toBe(0);
});

it('returns not found for an unknown ticket code', function () {
    $this->get(route('registrations.confirmation', 'EH-NOTAREALTICKET01'))->assertNotFound();
});
