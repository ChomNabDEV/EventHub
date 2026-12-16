<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationConfirmationMail;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $participants = Participant::query()
            ->withCount(['registrations as total_registrations_count'])
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->whereIn('status', ['registered', 'checked_in'])])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('last_registered_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'contacts' => Participant::count(),
            'returning' => Participant::has('registrations', '>', 1)->count(),
            'registrations' => \App\Models\Registration::whereIn('status', ['registered', 'checked_in'])->count(),
        ];

        return view('admin.participants.index', compact('participants', 'search', 'stats'));
    }

    public function show(Participant $participant): View
    {
        $participant->load(['registrations' => fn ($query) => $query->with('event:id,title,slug,starts_at,venue')->latest()]);

        return view('admin.participants.show', compact('participant'));
    }

    public function update(Request $request, Participant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $participant->update($validated);

        return back()->with('success', 'Participant profile updated.');
    }

    public function resendConfirmation(Participant $participant): RedirectResponse
    {
        $registration = $participant->registrations()
            ->with('event')
            ->whereIn('status', ['registered', 'checked_in'])
            ->latest()
            ->first();

        if (! $registration) {
            return back()->with('error', 'This participant does not have an active registration to resend.');
        }

        try {
            Mail::to($registration->email)->send(new RegistrationConfirmationMail($registration, $registration->locale ?: 'en'));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'The email could not be sent. Check your mail configuration and application log.');
        }

        return back()->with('success', 'Ticket confirmation email sent.');
    }
}
