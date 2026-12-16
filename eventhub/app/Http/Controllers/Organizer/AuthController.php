<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function register(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isSuperAdmin()
                ? redirect()->route('platform.dashboard')
                : redirect()->route('workspace.dashboard');
        }

        return view('organizer.auth.register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organization_name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'terms' => ['accepted'],
        ]);

        [$user, $organization] = DB::transaction(function () use ($validated): array {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => mb_strtolower($validated['email']),
                'password' => $validated['password'],
                'is_admin' => false,
                'is_super_admin' => false,
            ]);

            $baseSlug = Str::slug($validated['organization_name']) ?: 'organization';
            $slug = $baseSlug;
            $counter = 2;
            while (Organization::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            $organization = Organization::query()->create([
                'owner_id' => $user->id,
                'name' => $validated['organization_name'],
                'slug' => $slug,
                'contact_email' => $user->email,
                'status' => 'active',
            ]);

            $organization->users()->attach($user->id, [
                'role' => 'owner', 'status' => 'active', 'joined_at' => now(),
            ]);

            $freePlan = SubscriptionPlan::query()->firstOrCreate(
                ['code' => 'free'],
                ['name' => 'Free', 'description' => 'Starter access', 'price' => 0, 'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => 3, 'max_members' => 2, 'is_active' => true, 'sort_order' => 1],
            );

            $organization->subscriptions()->create([
                'plan_id' => $freePlan->id,
                'status' => 'active',
                'started_at' => now(),
            ]);

            return [$user, $organization];
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_organization_id', $organization->id);

        return redirect()->route('workspace.dashboard')->with('success', 'Your organizer workspace is ready.');
    }

    public function login(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->isSuperAdmin()) {
                return redirect()->route('platform.dashboard');
            }
            if (Auth::user()->organizations()->wherePivot('status', 'active')->exists()) {
                return redirect()->route('workspace.dashboard');
            }
        }

        return view('organizer.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The supplied credentials could not be verified.'])->onlyInput('email');
        }

        $user = Auth::user();
        if ($user->isSuperAdmin()) {
            $request->session()->regenerate();
            return redirect()->route('platform.dashboard');
        }

        $organization = $user->organizations()->wherePivot('status', 'active')->first();
        if (! $organization) {
            Auth::logout();
            return back()->withErrors(['email' => 'This account has no active organizer workspace.'])->onlyInput('email');
        }

        if ($organization->status !== 'active') {
            Auth::logout();
            return back()->withErrors(['email' => 'This organization is currently suspended.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('active_organization_id', $organization->id);

        return redirect()->intended(route('workspace.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('organizer.login');
    }
}
