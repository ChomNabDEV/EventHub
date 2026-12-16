<?php

namespace App\Console\Commands;

use App\Mail\EventReminderMail;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders {--hours=24 : Send reminders for events beginning within this many hours}';

    protected $description = 'Send one reminder email to each active attendee before an event starts.';

    public function handle(): int
    {
        $hours = max(1, min(168, (int) $this->option('hours')));
        $windowEnd = now()->addHours($hours);

        $events = Event::query()
            ->where('status', 'published')
            ->whereBetween('starts_at', [now(), $windowEnd])
            ->whereHas('registrations', fn ($query) => $query->where('status', 'registered')->whereNull('reminder_sent_at'))
            ->with(['registrations' => fn ($query) => $query->where('status', 'registered')->whereNull('reminder_sent_at')])
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($events as $event) {
            foreach ($event->registrations as $registration) {
                try {
                    Mail::to($registration->email)->send(new EventReminderMail(
                        $registration,
                        $event,
                        in_array($registration->locale, ['en', 'km'], true) ? $registration->locale : 'en',
                    ));
                    $registration->forceFill(['reminder_sent_at' => now()])->save();
                    $sent++;
                } catch (Throwable $exception) {
                    $failed++;
                    report($exception);
                    $this->error("Reminder failed for ticket {$registration->ticket_code}; it will be retried later.");
                }
            }
        }

        $this->info("Reminder emails sent: {$sent}. Failed: {$failed}. Events checked: {$events->count()}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
