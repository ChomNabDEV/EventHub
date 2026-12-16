<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $statsQuery = Registration::query()
            ->when($filters['event_id'], fn ($query) => $query->where('event_id', $filters['event_id']));

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'registered' => (clone $statsQuery)->where('status', 'registered')->count(),
            'checked_in' => (clone $statsQuery)->where('status', 'checked_in')->count(),
            'cancelled' => (clone $statsQuery)->where('status', 'cancelled')->count(),
        ];

        $registrations = $this->filteredQuery($filters)
            ->latest('registrations.created_at')
            ->paginate(15)
            ->withQueryString();

        $events = Event::query()
            ->orderByDesc('starts_at')
            ->get(['id', 'title', 'starts_at', 'status']);

        return view('admin.registrations.index', compact('registrations', 'events', 'stats', 'filters'));
    }

    public function checkIn(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:40'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $ticketCode = Str::upper(trim($validated['ticket_code']));

        $result = DB::transaction(function () use ($ticketCode, $validated): array {
            $query = Registration::query()
                ->with('event:id,title,status')
                ->where('ticket_code', $ticketCode)
                ->lockForUpdate();

            if (! empty($validated['event_id'])) {
                $query->where('event_id', $validated['event_id']);
            }

            $registration = $query->first();

            if (! $registration) {
                return ['ok' => false, 'code' => 'not_found', 'message' => 'No ticket matches that code. Check the code and try again.'];
            }

            if ($registration->event?->status === 'cancelled') {
                return ['ok' => false, 'code' => 'event_cancelled', 'message' => 'This event has been cancelled. The ticket cannot be checked in.'];
            }

            if ($registration->status === 'cancelled') {
                return ['ok' => false, 'code' => 'registration_cancelled', 'message' => 'This registration was cancelled and cannot be checked in.'];
            }

            if (! in_array($registration->payment_status, ['not_required', 'paid', 'partially_refunded'], true)) {
                return ['ok' => false, 'code' => 'payment_required', 'message' => 'Payment must be completed before this attendee can be checked in.'];
            }

            if ($registration->status === 'checked_in') {
                return [
                    'ok' => true,
                    'code' => 'already_checked_in',
                    'message' => 'This attendee has already checked in.',
                    'attendee' => $registration->full_name,
                    'event' => $registration->event?->title,
                    'checked_in_at' => $registration->checked_in_at?->format('d M Y, g:i A'),
                ];
            }

            $registration->forceFill([
                'status' => 'checked_in',
                'checked_in_at' => now(),
            ])->save();

            return [
                'ok' => true,
                'code' => 'checked_in',
                'message' => 'Check-in successful. Welcome to the event!',
                'attendee' => $registration->full_name,
                'event' => $registration->event?->title,
                'checked_in_at' => $registration->fresh()->checked_in_at?->format('d M Y, g:i A'),
            ];
        }, 3);

        if ($request->expectsJson()) {
            $httpStatus = match ($result['code']) {
                'not_found' => 404,
                'event_cancelled', 'registration_cancelled', 'payment_required' => 422,
                default => 200,
            };

            return response()->json($result, $httpStatus);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function cancel(Registration $registration): RedirectResponse
    {
        $result = DB::transaction(function () use ($registration): array {
            $lockedRegistration = Registration::query()->lockForUpdate()->findOrFail($registration->id);

            if ($lockedRegistration->status === 'checked_in') {
                return ['ok' => false, 'message' => 'An attendee who has already checked in cannot be cancelled.'];
            }

            if ($lockedRegistration->status === 'cancelled') {
                return ['ok' => false, 'message' => 'This registration is already cancelled.'];
            }

            $lockedRegistration->update(['status' => 'cancelled']);

            return ['ok' => true, 'message' => 'Registration cancelled. The reserved seat is now available again.'];
        }, 3);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $filename = 'eventhub-registrations-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM helps spreadsheet applications display Khmer names correctly.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Ticket code', 'Event', 'Attendee name', 'Email', 'Phone', 'Status', 'Registered at', 'Checked in at']);

            $this->filteredQuery($filters)->orderBy('registrations.id')->chunk(500, function ($rows) use ($output): void {
                foreach ($rows as $registration) {
                    fputcsv($output, [
                        $registration->ticket_code,
                        $registration->event?->title ?? '',
                        $registration->full_name,
                        $registration->email,
                        $registration->phone ?? '',
                        $registration->status,
                        $registration->created_at?->format('Y-m-d H:i:s') ?? '',
                        $registration->checked_in_at?->format('Y-m-d H:i:s') ?? '',
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'status' => ['nullable', 'in:registered,checked_in,cancelled'],
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'event_id' => $validated['event_id'] ?? null,
            'status' => $validated['status'] ?? '',
        ];
    }

    private function filteredQuery(array $filters)
    {
        return Registration::query()
            ->select('registrations.*')
            ->with('event:id,title,slug,starts_at,venue,status')
            ->when($filters['event_id'], fn ($query) => $query->where('registrations.event_id', $filters['event_id']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('registrations.status', $filters['status']))
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = $filters['search'];
                $query->where(function ($nested) use ($search): void {
                    $nested->where('registrations.full_name', 'like', "%{$search}%")
                        ->orWhere('registrations.email', 'like', "%{$search}%")
                        ->orWhere('registrations.phone', 'like', "%{$search}%")
                        ->orWhere('registrations.ticket_code', 'like', "%{$search}%")
                        ->orWhereHas('event', fn ($eventQuery) => $eventQuery->where('title', 'like', "%{$search}%"));
                });
            });
    }
}
