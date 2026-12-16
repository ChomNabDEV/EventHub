<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'events' => Event::count(),
            'published' => Event::where('status', 'published')->count(),
            'registrations' => Registration::whereIn('status', ['registered', 'checked_in'])->count(),
            'checked_in' => Registration::where('status', 'checked_in')->count(),
        ];

        $upcomingEvents = Event::query()
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->whereIn('status', ['registered', 'checked_in'])])
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $recentRegistrations = Registration::query()
            ->with('event:id,title,slug')
            ->latest()
            ->limit(6)
            ->get();

        $recentEvents = Event::query()
            ->withCount('registrations')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'upcomingEvents', 'recentRegistrations', 'recentEvents'));
    }
}
