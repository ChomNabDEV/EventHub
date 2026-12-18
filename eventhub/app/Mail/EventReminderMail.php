<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Registration $registration,
        public Event $event,
        string $locale = 'en',
    ) {
        // Use Laravel Mailable's inherited locale property instead of
        // redeclaring a typed $locale property on the child class.
        $this->locale = $locale;
    }

    public function envelope(): Envelope
    {
        $subject = $this->locale === 'km'
            ? 'សេចក្តីរំលឹក៖ ព្រឹត្តិការណ៍របស់អ្នកជិតមកដល់ហើយ'
            : 'Reminder: your EventHub event is coming up';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-reminder',
            with: [
                'registration' => $this->registration,
                'event' => $this->event,
                'locale' => $this->locale,
            ],
        );
    }
}
