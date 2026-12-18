<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Registration $registration,
        string $locale = 'en',
    ) {
        // Use Laravel Mailable's inherited locale property. Do not redeclare it
        // with a type: PHP requires compatibility with the parent property.
        $this->locale = $locale;

        $this->registration->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        $subject = $this->locale === 'km'
            ? 'ការចុះឈ្មោះរបស់អ្នកត្រូវបានបញ្ជាក់ - EventHub'
            : 'Your event registration is confirmed - EventHub';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-confirmation',
            with: [
                'registration' => $this->registration,
                'locale' => $this->locale,
            ],
        );
    }
}
