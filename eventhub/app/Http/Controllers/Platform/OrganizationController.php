<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $organizations = Organization::query()->with('owner:id,name,email')->withCount(['users', 'events'])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = trim((string) $request->query('search'));
                $q->where(fn ($nested) => $nested->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%"));
            })
            ->when(in_array($request->query('status'), ['active', 'suspended'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->paginate(20)->withQueryString();
        return view('platform.organizations.index', ['organizations' => $organizations, 'search' => (string) $request->query('search', ''), 'status' => (string) $request->query('status', '')]);
    }

    public function toggleStatus(Organization $organization): RedirectResponse
    {
        $organization->update(['status' => $organization->status === 'active' ? 'suspended' : 'active']);
        return back()->with('success', $organization->status === 'active' ? 'Organization reactivated.' : 'Organization suspended.');
    }
}
