<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('organizer.login'));
        }

        $user = Auth::user();
        $activeId = (int) $request->session()->get('active_organization_id', 0);
        $memberships = $user->organizations()->wherePivot('status', 'active');
        $organization = $activeId > 0
            ? (clone $memberships)->where('organizations.id', $activeId)->first()
            : null;

        if (! $organization) {
            $organization = (clone $memberships)->orderBy('organizations.name')->first();
        }

        abort_unless($organization, 403, 'This account is not an active member of an organization.');
        abort_unless($organization->status === 'active', 403, 'This organization is suspended. Contact the platform administrator.');

        $request->session()->put('active_organization_id', $organization->id);
        $request->attributes->set('currentOrganization', $organization);
        $request->attributes->set('organizationRole', $organization->pivot->role);

        View::share('currentOrganization', $organization);
        View::share('currentOrganizationRole', $organization->pivot->role);
        View::share('userOrganizations', (clone $memberships)->get());

        return $next($request);
    }
}
