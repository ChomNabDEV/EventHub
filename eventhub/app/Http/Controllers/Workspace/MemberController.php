<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->attributes->get('currentOrganization');
        $members = $organization->users()->orderBy('name')->paginate(20);

        return view('workspace.members.index', compact('organization', 'members'));
    }

    public function store(Request $request): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190', 'exists:users,email'],
            'role' => ['required', Rule::in(['admin', 'manager', 'staff', 'viewer'])],
        ]);
        $user = User::query()->where('email', mb_strtolower($data['email']))->firstOrFail();

        $result = DB::transaction(function () use ($organization, $user, $data): string {
            // Lock the organization so concurrent invitations cannot exceed the member allowance.
            $lockedOrganization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            if ($lockedOrganization->users()->where('users.id', $user->id)->exists()) {
                return 'exists';
            }

            $subscription = $lockedOrganization->currentSubscription()->with('plan')->first();
            $plan = $subscription?->plan ?? SubscriptionPlan::query()->where('code', 'free')->first();
            $maxMembers = $plan?->max_members;
            if ($maxMembers !== null && $lockedOrganization->users()->wherePivot('status', 'active')->count() >= $maxMembers) {
                return 'limit';
            }

            $lockedOrganization->users()->attach($user->id, [
                'role' => $data['role'],
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return 'added';
        }, 3);

        return match ($result) {
            'exists' => back()->withErrors(['email' => 'This user is already a member.']),
            'limit' => back()->with('error', 'Your plan has reached its team-member limit. Ask the organization owner to review the subscription plan.'),
            default => back()->with('success', 'Existing EventHub account added to your organization.'),
        };
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $member = $organization->users()->where('users.id', $user)->firstOrFail();
        if ($member->pivot->role === 'owner') {
            return back()->with('error', 'The organization owner role cannot be changed here.');
        }

        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'manager', 'staff', 'viewer'])]]);
        $organization->users()->updateExistingPivot($member->id, ['role' => $data['role']]);

        return back()->with('success', 'Member role updated.');
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $organization = $request->attributes->get('currentOrganization');
        $member = $organization->users()->where('users.id', $user)->firstOrFail();
        if ($member->pivot->role === 'owner') {
            return back()->with('error', 'Transfer ownership before removing the owner.');
        }

        $organization->users()->detach($member->id);

        return back()->with('success', 'Member removed from this organization.');
    }
}
