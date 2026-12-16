<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $period = (string) $request->query('period', '');
        $category = (string) $request->query('category', '');

        $eventsQuery = Event::query()
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('organization_id')
                    ->orWhereHas('organization', fn (Builder $orgQuery) => $orgQuery->where('status', 'active'));
            })
            ->with('category:id,name,slug,color')
            ->withCount(['registrations as active_registrations_count' => function (Builder $query): void {
                $query->whereIn('status', ['registered', 'checked_in']);
            }]);

        if ($search !== '') {
            $eventsQuery->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('venue', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($period === 'today') {
            $eventsQuery->whereDate('starts_at', today());
        } elseif ($period === 'week') {
            $eventsQuery->whereBetween('starts_at', [now(), now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $eventsQuery->whereBetween('starts_at', [now(), now()->endOfMonth()]);
        } else {
            $period = '';
        }

        if ($category !== '') {
            $eventsQuery->whereHas('category', fn (Builder $query) => $query->where('slug', $category)->where('is_active', true));
        }

        $events = $eventsQuery->orderBy('starts_at')->paginate(9)->withQueryString();

        $featuredEvent = Event::query()
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('organization_id')
                    ->orWhereHas('organization', fn (Builder $orgQuery) => $orgQuery->where('status', 'active'));
            })
            ->with('category:id,name,slug,color')
            ->withCount(['registrations as active_registrations_count' => function (Builder $query): void {
                $query->whereIn('status', ['registered', 'checked_in']);
            }])
            ->orderBy('starts_at')
            ->first();

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'color']);

        return view('public.events.index', compact('events', 'featuredEvent', 'search', 'period', 'category', 'categories'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'published' && ($event->organization_id === null || $event->organization?->status === 'active'), 404);

        $event->load(['category:id,name,slug,color', 'organization:id,name,slug']);
        $event->loadCount(['registrations as active_registrations_count' => function (Builder $query): void {
            $query->whereIn('status', ['registered', 'checked_in']);
        }]);

        $remainingSeats = max(0, $event->capacity - $event->active_registrations_count);
        $registrationOpen = $event->starts_at->isFuture() && $remainingSeats > 0;

        return view('public.events.show', compact('event', 'remainingSeats', 'registrationOpen'));
    }
}
