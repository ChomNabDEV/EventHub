<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $categoryId = $request->query('category_id');

        $events = Event::query()
            ->with(['creator:id,name', 'category:id,name,color'])
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->whereIn('status', ['registered', 'checked_in'])])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['draft', 'published', 'cancelled'], true), fn ($query) => $query->where('status', $status))
            ->when(is_numeric($categoryId), fn ($query) => $query->where('category_id', (int) $categoryId))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.events.index', compact('events', 'search', 'status', 'categoryId', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.events.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $banner = $validated['banner_image'] ?? null;
        unset($validated['banner_image']);

        $event = new Event();
        $event->fill($validated);
        $event->user_id = Auth::id();
        $event->organization_id = Organization::query()->where('owner_id', Auth::id())->value('id');
        $event->slug = $this->uniqueSlug($validated['title']);

        if ($banner) {
            $event->banner_image_path = $banner->store('events', 'public');
        }

        $event->save();

        return redirect()->route('admin.events.index')->with('success', 'Event created successfully.');
    }

    public function edit(Event $event): View
    {
        $event->loadCount(['registrations as active_registrations_count' => fn ($query) => $query->whereIn('status', ['registered', 'checked_in'])]);
        $categories = Category::query()->where('is_active', true)->orWhere('id', $event->category_id)->orderBy('name')->get(['id', 'name']);

        return view('admin.events.edit', compact('event', 'categories'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $this->validatedData($request, $event);
        $banner = $validated['banner_image'] ?? null;
        unset($validated['banner_image']);

        $event->fill($validated);
        $event->slug = $this->uniqueSlug($validated['title'], $event->id);

        if ($banner) {
            if ($event->banner_image_path) {
                Storage::disk('public')->delete($event->banner_image_path);
            }
            $event->banner_image_path = $banner->store('events', 'public');
        }

        $event->save();

        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully.');
    }

    public function updateStatus(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled'])],
        ]);

        $event->update(['status' => $validated['status']]);

        return back()->with('success', 'Event status updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        if ($event->registrations()->exists()) {
            return back()->with('error', 'This event has registrations and cannot be deleted. Cancel it instead.');
        }

        if ($event->banner_image_path) {
            Storage::disk('public')->delete($event->banner_image_path);
        }

        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully.');
    }

    private function validatedData(Request $request, ?Event $event = null): array
    {
        $minimumCapacity = $event
            ? max(1, $event->registrations()->whereIn('status', ['registered', 'checked_in'])->count())
            : 1;

        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:10000'],
            'venue' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:'.$minimumCapacity, 'max:1000000'],
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled'])],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $counter = 2;

        while (Event::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
