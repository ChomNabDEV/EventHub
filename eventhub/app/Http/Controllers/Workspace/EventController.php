<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $events = Event::query()->where('organization_id', $organization->id)
            ->with('category:id,name,color')
            ->withCount(['registrations as active_registrations_count' => fn ($q) => $q->whereIn('status', ['registered', 'checked_in'])])
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.trim($request->string('search')).'%'))
            ->when(in_array($request->query('status'), ['draft', 'published', 'cancelled'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->paginate(10)->withQueryString();

        return view('workspace.events.index', ['events' => $events, 'search' => (string) $request->query('search', ''), 'status' => (string) $request->query('status', '')]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        if (! $this->hasEventCapacity($organization)) {
            return redirect()->route('workspace.dashboard')->with('error', 'Your organization has reached its event limit. Ask the organization owner to review the subscription plan.');
        }
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        return view('workspace.events.form', ['event' => new Event(), 'categories' => $categories, 'mode' => 'create']);
    }

    public function store(Request $request): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $this->validated($request);
        $banner = $data['banner_image'] ?? null;
        unset($data['banner_image']);

        $event = DB::transaction(function () use ($organization, $data, $banner): ?Event {
            // Serialize event creation so parallel requests cannot exceed the plan limit.
            $lockedOrganization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            if (! $this->hasEventCapacity($lockedOrganization)) {
                return null;
            }

            $event = new Event($data);
            // Explicitly persist ticket pricing during event creation.
            $event->ticket_price = $data['ticket_price'];
            $event->ticket_currency = $data['ticket_currency'];
            $event->user_id = Auth::id();
            $event->organization_id = $lockedOrganization->id;
            $event->slug = $this->uniqueSlug($data['title']);
            if ($banner) $event->banner_image_path = $banner->store('events', 'public');
            $event->save();

            return $event;
        }, 3);

        if (! $event) {
            return redirect()->route('workspace.dashboard')->with('error', 'Your organization has reached its event limit. Ask the organization owner to review the subscription plan.');
        }

        return redirect()->route('workspace.events.index')->with('success', 'Event created successfully.');
    }

    public function edit(Request $request, int $event): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $event = Event::query()->where('organization_id', $organization->id)->findOrFail($event);
        $categories = Category::query()->where('is_active', true)->orWhere('id', $event->category_id)->orderBy('name')->get(['id', 'name']);
        return view('workspace.events.form', ['event' => $event, 'categories' => $categories, 'mode' => 'edit']);
    }

    public function update(Request $request, int $event): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $event = Event::query()->where('organization_id', $organization->id)->findOrFail($event);
        $data = $this->validated($request, $event);
        $banner = $data['banner_image'] ?? null;
        unset($data['banner_image']);
        $event->fill($data);
        // Explicitly persist ticket pricing during event updates.
        $event->ticket_price = $data['ticket_price'];
        $event->ticket_currency = $data['ticket_currency'];
        $event->slug = $this->uniqueSlug($data['title'], $event->id);
        if ($banner) {
            if ($event->banner_image_path) Storage::disk('public')->delete($event->banner_image_path);
            $event->banner_image_path = $banner->store('events', 'public');
        }
        $event->save();
        return redirect()->route('workspace.events.index')->with('success', 'Event updated successfully.');
    }

    public function destroy(Request $request, int $event): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $event = Event::query()->where('organization_id', $organization->id)->findOrFail($event);
        if ($event->registrations()->exists()) return back()->with('error', 'This event has registrations. Cancel it instead of deleting it.');
        if ($event->banner_image_path) Storage::disk('public')->delete($event->banner_image_path);
        $event->delete();
        return redirect()->route('workspace.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request, ?Event $event = null): array
    {
        $minimum = $event ? max(1, $event->registrations()->whereIn('status', ['registered', 'checked_in'])->count()) : 1;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:10000'],
            'venue' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:'.$minimum, 'max:1000000'],
            'ticket_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'ticket_currency' => ['required', Rule::in(['USD', 'KHR'])],
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled'])],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $price = (float) $data['ticket_price'];
        if ($price > 0 && $data['ticket_currency'] === 'USD' && $price < 0.01) {
            throw ValidationException::withMessages(['ticket_price' => 'USD ticket prices must be at least $0.01.']);
        }
        if ($price > 0 && $data['ticket_currency'] === 'KHR' && ($price < 100 || floor($price) !== $price)) {
            throw ValidationException::withMessages(['ticket_price' => 'KHR ticket prices must be whole numbers of at least 100៛.']);
        }
        if ($event && $event->registrations()->exists() && $data['ticket_currency'] !== $event->ticket_currency) {
            throw ValidationException::withMessages(['ticket_currency' => 'Ticket currency cannot be changed after guests have registered. Change the price only, or create a new event for a different currency.']);
        }

        return $data;
    }

    private function hasEventCapacity($organization): bool
    {
        $subscription = $organization->currentSubscription()->with('plan')->first();
        $plan = $subscription?->plan ?? SubscriptionPlan::query()->where('code', 'free')->first();
        return ! $plan || $plan->max_events === null || $organization->events()->count() < $plan->max_events;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $counter = 2;
        while (Event::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) $slug = $base.'-'.$counter++;
        return $slug;
    }
}
