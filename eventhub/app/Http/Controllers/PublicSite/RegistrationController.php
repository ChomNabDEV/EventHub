<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationConfirmationMail;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $request->merge([
            'full_name' => trim((string) $request->input('full_name', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'phone' => trim((string) $request->input('phone', '')),
        ]);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please confirm that your registration information is correct.',
        ]);

        $registration = DB::transaction(function () use ($event, $validated): Registration {
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->getKey());

            abort_unless($lockedEvent->status === 'published' && ($lockedEvent->organization_id === null || $lockedEvent->organization?->status === 'active'), 404);

            if ($lockedEvent->starts_at->isPast()) {
                throw ValidationException::withMessages([
                    'registration' => 'Registration for this event has closed.',
                ]);
            }

            $alreadyRegistered = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('email', $validated['email'])
                ->exists();

            if ($alreadyRegistered) {
                throw ValidationException::withMessages([
                    'email' => 'This email address is already registered for this event.',
                ]);
            }

            $activeRegistrations = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->whereIn('status', ['registered', 'checked_in'])
                ->count();

            if ($activeRegistrations >= $lockedEvent->capacity) {
                throw ValidationException::withMessages([
                    'registration' => 'Sorry, this event has reached its registration capacity.',
                ]);
            }

            $participant = Participant::query()->firstOrNew(['email' => $validated['email']]);
            $participant->full_name = $validated['full_name'];
            $participant->phone = $validated['phone'] !== '' ? $validated['phone'] : null;
            $participant->last_registered_at = now();
            $participant->save();

            do {
                $ticketCode = 'EH-'.Str::upper(Str::random(14));
            } while (Registration::query()->where('ticket_code', $ticketCode)->exists());

            return Registration::create([
                'event_id' => $lockedEvent->id,
                'participant_id' => $participant->id,
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] !== '' ? $validated['phone'] : null,
                'ticket_code' => $ticketCode,
                'status' => 'registered',
                'locale' => in_array(app()->getLocale(), ['en', 'km'], true) ? app()->getLocale() : 'en',
            ]);
        }, 3);

        $mailSent = true;
        try {
            Mail::to($registration->email)->send(new RegistrationConfirmationMail($registration->load('event'), $registration->locale));
        } catch (Throwable $exception) {
            $mailSent = false;
            Log::warning('EventHub registration confirmation email could not be sent.', [
                'registration_id' => $registration->id,
                'ticket_code' => $registration->ticket_code,
                'error' => $exception->getMessage(),
            ]);
        }

        $redirect = redirect()
            ->route('registrations.confirmation', $registration->ticket_code)
            ->with('success', 'Your seat is reserved. Your ticket is ready.');

        return $mailSent
            ? $redirect
            : $redirect->with('mail_warning', 'Your registration is saved, but the confirmation email could not be sent. Please keep your ticket code.');
    }

    public function show(string $ticketCode): Response|View
    {
        $registration = Registration::query()
            ->with(['event', 'participant'])
            ->where('ticket_code', $ticketCode)
            ->firstOrFail();

        return response()
            ->view('public.registrations.confirmation', compact('registration'))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
