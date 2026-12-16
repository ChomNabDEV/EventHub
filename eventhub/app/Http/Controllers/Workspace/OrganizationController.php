<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function edit(Request $request): View
    {
        return view('workspace.organization.edit', ['organization' => $request->attributes->get('currentOrganization')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);
        unset($data['logo'], $data['remove_logo']);
        if ($request->boolean('remove_logo') && $organization->logo_path) {
            Storage::disk('public')->delete($organization->logo_path);
            $data['logo_path'] = null;
        }
        if ($request->hasFile('logo')) {
            if ($organization->logo_path) Storage::disk('public')->delete($organization->logo_path);
            $data['logo_path'] = $request->file('logo')->store('organization-logos', 'public');
        }
        $organization->update($data);
        return back()->with('success', 'Organization profile updated.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['organization_id' => ['required', 'integer']]);
        $organization = $request->user()->organizations()->wherePivot('status', 'active')
            ->where('organizations.id', $data['organization_id'])->firstOrFail();
        abort_unless($organization->status === 'active', 403, 'This organization is suspended.');
        $request->session()->put('active_organization_id', $organization->id);
        return redirect()->route('workspace.dashboard')->with('success', 'Workspace switched.');
    }
}
