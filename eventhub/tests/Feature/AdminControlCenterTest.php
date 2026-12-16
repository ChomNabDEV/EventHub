<?php

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to the admin login page', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));
});

it('blocks authenticated non-admin users from the admin area', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

it('allows an administrator to sign in', function () {
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'strong-password-123',
        'is_admin' => true,
    ]);

    $this->post(route('admin.login.store'), [
        'email' => 'admin@example.test',
        'password' => 'strong-password-123',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('allows an administrator to create an event', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.events.store'), [
        'title' => 'Cambodia Tech Leaders Forum',
        'summary' => 'A gathering for technology leaders.',
        'description' => 'A full-day event for the local technology community.',
        'venue' => 'Phnom Penh Convention Center',
        'address' => 'Phnom Penh, Cambodia',
        'starts_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(10)->addHours(5)->format('Y-m-d H:i:s'),
        'capacity' => 250,
        'status' => 'published',
    ])->assertRedirect(route('admin.events.index'));

    $this->assertDatabaseHas('events', [
        'title' => 'Cambodia Tech Leaders Forum',
        'slug' => 'cambodia-tech-leaders-forum',
        'user_id' => $admin->id,
        'status' => 'published',
    ]);
});

it('does not allow deleting an event that already has registrations', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $event = Event::create([
        'user_id' => $admin->id,
        'title' => 'Registered Event',
        'slug' => 'registered-event',
        'summary' => null,
        'description' => 'An event with an existing registration.',
        'venue' => 'Phnom Penh',
        'address' => null,
        'starts_at' => now()->addDays(5),
        'ends_at' => null,
        'capacity' => 50,
        'status' => 'published',
    ]);

    Registration::create([
        'event_id' => $event->id,
        'full_name' => 'Sample Participant',
        'email' => 'participant@example.test',
        'phone' => null,
        'ticket_code' => 'EH-TEST-001',
        'status' => 'registered',
        'checked_in_at' => null,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.events.destroy', $event))
        ->assertRedirect(route('admin.events.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('events', ['id' => $event->id]);
});
