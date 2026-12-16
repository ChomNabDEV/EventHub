<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $events = Event::query()->where('organization_id', $organization->id);
        $eventIds = (clone $events)->select('id');

        $stats = [
            'events' => (clone $events)->count(),
            'published' => (clone $events)->where('status', 'published')->count(),
            'registrations' => Registration::query()->whereIn('event_id', $eventIds)->whereIn('status', ['registered', 'checked_in'])->count(),
            'checked_in' => Registration::query()->whereIn('event_id', $eventIds)->where('status', 'checked_in')->count(),
        ];

        $recentEvents = (clone $events)->withCount('registrations')->latest()->limit(6)->get();
        $subscription = $organization->currentSubscription()->with('plan')->first();

        return view('workspace.dashboard', compact('organization', 'stats', 'recentEvents', 'subscription'));
    }
}
