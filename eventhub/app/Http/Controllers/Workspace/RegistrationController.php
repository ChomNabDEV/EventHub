<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $eventIds = $organization->events()->select('id');
        $registrations = Registration::query()->with('event:id,title,starts_at,venue')
            ->whereIn('event_id', $eventIds)
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->query('search'));
                $query->where(fn ($nested) => $nested->where('full_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('ticket_code', 'like', "%{$term}%"));
            })
            ->when(in_array($request->query('status'), ['registered', 'checked_in', 'cancelled'], true), fn ($query) => $query->where('status', $request->query('status')))
            ->latest()->paginate(20)->withQueryString();

        $stats = [
            'registered' => Registration::query()->whereIn('event_id', $eventIds)->where('status', 'registered')->count(),
            'checked_in' => Registration::query()->whereIn('event_id', $eventIds)->where('status', 'checked_in')->count(),
            'cancelled' => Registration::query()->whereIn('event_id', $eventIds)->where('status', 'cancelled')->count(),
        ];

        return view('workspace.registrations.index', [
            'registrations' => $registrations,
            'stats' => $stats,
            'search' => (string) $request->query('search', ''),
            'status' => (string) $request->query('status', ''),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate(['ticket_code' => ['required', 'string', 'max:40']]);
        $organization = $request->attributes->get('currentOrganization');

        $result = DB::transaction(function () use ($organization, $data): string {
            $registration = Registration::query()
                ->where('ticket_code', trim($data['ticket_code']))
                ->whereHas('event', fn ($query) => $query->where('organization_id', $organization->id))
                ->lockForUpdate()->first();

            if (! $registration) return 'not_found';
            if ($registration->status === 'cancelled') return 'cancelled';
            if ($registration->status === 'checked_in') return 'already_checked_in';
            if (! in_array($registration->payment_status, ['not_required', 'paid', 'partially_refunded'], true)) return 'payment_required';

            $registration->update(['status' => 'checked_in', 'checked_in_at' => now()]);
            return 'checked_in';
        }, 3);

        return match ($result) {
            'checked_in' => back()->with('success', 'Ticket verified. Attendee checked in.'),
            'already_checked_in' => back()->with('error', 'This ticket has already been checked in.'),
            'cancelled' => back()->with('error', 'This registration was cancelled and cannot be checked in.'),
            'payment_required' => back()->with('error', 'Payment must be completed before this guest can be checked in.'),
            default => back()->withErrors(['ticket_code' => 'Ticket code not found in this organization.']),
        };
    }

    public function export(Request $request): StreamedResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $eventIds = $organization->events()->select('id');
        $query = Registration::query()->with('event:id,title,starts_at')->whereIn('event_id', $eventIds)
            ->when(in_array($request->query('status'), ['registered', 'checked_in', 'cancelled'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = trim((string) $request->query('search'));
                $q->where(fn ($nested) => $nested->where('full_name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('ticket_code', 'like', "%{$term}%"));
            });

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            if (! $output) return;
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Event', 'Attendee', 'Email', 'Phone', 'Ticket code', 'Status', 'Registered at', 'Checked in at']);
            $query->orderBy('id')->chunk(300, function ($rows) use ($output): void {
                foreach ($rows as $row) {
                    fputcsv($output, [$row->event?->title ?? '', $row->full_name, $row->email, $row->phone ?? '', $row->ticket_code, $row->status, $row->created_at?->format('Y-m-d H:i:s') ?? '', $row->checked_in_at?->format('Y-m-d H:i:s') ?? '']);
                }
            });
            fclose($output);
        }, 'organization-attendees-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }
}
