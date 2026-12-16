<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeEventHubAnalyticsEvent(User $admin, array $attributes = []): Event
{
    return Event::create(array_merge([
        'user_id' => $admin->id,
        'title' => 'Cambodia Digital Business Forum',
        'slug' => 'cambodia-digital-business-forum',
        'summary' => 'A business and technology event.',
        'description' => 'A gathering for Cambodian business professionals.',
        'venue' => 'Phnom Penh, Cambodia',
        'address' => 'Phnom Penh, Cambodia',
        'starts_at' => Carbon::parse('2026-12-20 09:00:00'),
        'ends_at' => Carbon::parse('2026-12-20 17:00:00'),
        'capacity' => 100,
        'status' => 'published',
    ], $attributes));
}

function makeEventHubAnalyticsRegistration(Event $event, array $attributes = []): Registration
{
    return Registration::create(array_merge([
        'event_id' => $event->id,
        'full_name' => 'Sokha Chan',
        'email' => 'sokha-'.uniqid().'@example.test',
        'phone' => '012345678',
        'ticket_code' => 'EH-'.strtoupper(bin2hex(random_bytes(7))),
        'status' => 'registered',
    ], $attributes));
}

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($this->admin);
});

it('shows the business intelligence report to administrators', function () {
    $event = makeEventHubAnalyticsEvent($this->admin);
    $registration = makeEventHubAnalyticsRegistration($event);
    $registration->forceFill(['created_at' => Carbon::parse('2026-12-10 10:00:00')])->save();

    $this->get(route('admin.analytics.index', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-16',
    ]))
        ->assertOk()
        ->assertSee('Business intelligence')
        ->assertSee('Registration & check-in trends')
        ->assertSee('Event performance comparison')
        ->assertSee('Sokha Chan')
        ->assertSee('data-analytics-chart');
});

it('calculates attendance and capacity metrics without counting cancelled registrations as active', function () {
    $event = makeEventHubAnalyticsEvent($this->admin, ['capacity' => 10]);

    $pending = makeEventHubAnalyticsRegistration($event, ['status' => 'registered']);
    $pending->forceFill(['created_at' => Carbon::parse('2026-12-04 10:00:00')])->save();

    $checkedIn = makeEventHubAnalyticsRegistration($event, [
        'status' => 'checked_in',
        'checked_in_at' => Carbon::parse('2026-12-05 11:00:00'),
    ]);
    $checkedIn->forceFill(['created_at' => Carbon::parse('2026-12-05 09:00:00')])->save();

    $cancelled = makeEventHubAnalyticsRegistration($event, ['status' => 'cancelled']);
    $cancelled->forceFill(['created_at' => Carbon::parse('2026-12-06 09:00:00')])->save();

    $this->get(route('admin.analytics.index', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-16',
        'event_id' => $event->id,
    ]))
        ->assertOk()
        ->assertSee('50.0%')
        ->assertSee('20.0%')
        ->assertSee('Total registrations');
});

it('filters the report by event and registration date', function () {
    $event = makeEventHubAnalyticsEvent($this->admin);
    $otherEvent = makeEventHubAnalyticsEvent($this->admin, [
        'title' => 'Other Event',
        'slug' => 'other-event',
    ]);

    $inRange = makeEventHubAnalyticsRegistration($event, ['full_name' => 'Included Participant']);
    $inRange->forceFill(['created_at' => Carbon::parse('2026-12-08 10:00:00')])->save();

    $otherEventRegistration = makeEventHubAnalyticsRegistration($otherEvent, ['full_name' => 'Other Event Participant']);
    $otherEventRegistration->forceFill(['created_at' => Carbon::parse('2026-12-08 10:00:00')])->save();

    $outsideRange = makeEventHubAnalyticsRegistration($event, ['full_name' => 'Outside Period Participant']);
    $outsideRange->forceFill(['created_at' => Carbon::parse('2026-11-01 10:00:00')])->save();

    $this->get(route('admin.analytics.index', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-16',
        'event_id' => $event->id,
    ]))
        ->assertOk()
        ->assertSee('Included Participant')
        ->assertDontSee('Other Event Participant')
        ->assertDontSee('Outside Period Participant');
});

it('exports the selected analytics period as a private utf-8 csv', function () {
    $event = makeEventHubAnalyticsEvent($this->admin);
    $registration = makeEventHubAnalyticsRegistration($event, ['full_name' => 'សុខា ចាន់']);
    $registration->forceFill(['created_at' => Carbon::parse('2026-12-09 10:00:00')])->save();

    $response = $this->get(route('admin.analytics.export', [
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-16',
        'event_id' => $event->id,
    ]));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('cache-control', 'no-store, private');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('សុខា ចាន់');
    expect($content)->toContain($registration->ticket_code);
});

it('rejects reporting windows longer than ninety days', function () {
    $this->get(route('admin.analytics.index', [
        'date_from' => '2026-01-01',
        'date_to' => '2026-12-16',
    ]))->assertSessionHasErrors('date_to');
});

it('accepts an inclusive ninety-calendar-day reporting window', function () {
    $this->get(route('admin.analytics.index', [
        'date_from' => '2026-09-18',
        'date_to' => '2026-12-16',
    ]))->assertOk();
});

it('requires administrator access for analytics and exports', function () {
    auth()->logout();

    $this->get(route('admin.analytics.index'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.analytics.export'))->assertRedirect(route('admin.login'));
});
