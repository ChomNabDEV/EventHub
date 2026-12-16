<?php

use App\Mail\EventReminderMail;
use App\Mail\RegistrationConfirmationMail;
use App\Models\Category;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function patch06Admin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

function patch06Event(array $attributes = []): Event
{
    $admin = patch06Admin();

    return Event::create(array_merge([
        'user_id' => $admin->id,
        'title' => 'Khmer Digital Skills Summit',
        'slug' => 'khmer-digital-skills-summit',
        'summary' => 'A practical technology summit.',
        'description' => 'A community event with practical sessions.',
        'venue' => 'Phnom Penh',
        'address' => 'Phnom Penh, Cambodia',
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addHours(3),
        'capacity' => 100,
        'status' => 'published',
    ], $attributes));
}

it('creates a participant CRM profile and sends a registration confirmation', function () {
    Mail::fake();
    $event = patch06Event();

    $this->withSession(['locale' => 'km'])->post(route('registrations.store', $event->slug), [
        'full_name' => 'សុខា ចាន់',
        'email' => 'sokha@example.test',
        'phone' => '012345678',
        'terms' => '1',
    ])->assertRedirect();

    $participant = Participant::query()->where('email', 'sokha@example.test')->firstOrFail();
    $registration = Registration::query()->where('email', 'sokha@example.test')->firstOrFail();

    expect($registration->participant_id)->toBe($participant->id);
    expect($registration->locale)->toBe('km');
    expect($participant->full_name)->toBe('សុខា ចាន់');
    Mail::assertSent(RegistrationConfirmationMail::class);
});

it('shows participant history to administrators and protects the CRM from guests', function () {
    $event = patch06Event();
    $participant = Participant::create([
        'full_name' => 'Dara Kim',
        'email' => 'dara@example.test',
        'phone' => '010222333',
        'last_registered_at' => now(),
    ]);
    Registration::create([
        'event_id' => $event->id,
        'participant_id' => $participant->id,
        'full_name' => $participant->full_name,
        'email' => $participant->email,
        'phone' => $participant->phone,
        'ticket_code' => 'EH-CRM-TEST-001',
        'status' => 'registered',
        'locale' => 'en',
    ]);

    $this->get(route('admin.participants.index'))->assertRedirect(route('admin.login'));

    $this->actingAs(patch06Admin())
        ->get(route('admin.participants.show', $participant))
        ->assertOk()
        ->assertSee('Dara Kim')
        ->assertSee('Khmer Digital Skills Summit')
        ->assertSee('EH-CRM-TEST-001');
});

it('allows administrators to create categories and filter public events by category', function () {
    $admin = patch06Admin();

    $this->actingAs($admin)->post(route('admin.categories.store'), [
        'name' => 'Technology',
        'description' => 'Technology and innovation events.',
        'color' => '#16a085',
        'is_active' => '1',
    ])->assertRedirect();

    $category = Category::query()->where('slug', 'technology')->firstOrFail();
    $event = patch06Event(['category_id' => $category->id]);

    $this->get(route('events.index', ['category' => 'technology']))
        ->assertOk()
        ->assertSee($event->title);
});

it('allows administrators to save organizer branding settings', function () {
    $admin = patch06Admin();

    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'organization_name' => 'Sovann Events',
        'tagline' => 'Creating meaningful moments.',
        'contact_email' => 'hello@sovannevents.test',
        'contact_phone' => '012345678',
        'address' => 'Phnom Penh, Cambodia',
    ])->assertRedirect();

    $this->assertDatabaseHas('site_settings', [
        'organization_name' => 'Sovann Events',
        'contact_email' => 'hello@sovannevents.test',
        'updated_by' => $admin->id,
    ]);
});

it('remembers the selected Khmer language in the session', function () {
    $this->get(route('language.switch', 'km'))->assertRedirect();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('ព្រឹត្តិការណ៍ខាងមុខ', false);

    expect(session('locale'))->toBe('km');
});

it('sends a one-time reminder per registration for events starting within the reminder window', function () {
    Mail::fake();
    $event = patch06Event(['starts_at' => now()->addHours(12)]);
    $registration = Registration::create([
        'event_id' => $event->id,
        'full_name' => 'Malis Chea',
        'email' => 'malis@example.test',
        'ticket_code' => 'EH-REMINDER-TEST01',
        'status' => 'registered',
        'locale' => 'en',
    ]);

    Artisan::call('events:send-reminders');

    Mail::assertSent(EventReminderMail::class);
    expect($registration->fresh()->reminder_sent_at)->not->toBeNull();

    Artisan::call('events:send-reminders');
    Mail::assertSentCount(1);
});
