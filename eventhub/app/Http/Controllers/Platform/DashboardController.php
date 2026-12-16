<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BillingPayment;
use App\Models\Organization;
use App\Models\OrganizationSubscription;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'organizations' => Organization::query()->count(),
            'active_organizations' => Organization::query()->where('status', 'active')->count(),
            'users' => User::query()->count(),
            'active_subscriptions' => OrganizationSubscription::query()->where('status', 'active')->count(),
            'pending_payments' => BillingPayment::query()->where('status', 'pending')->count(),
        ];
        $recentOrganizations = Organization::query()->with('owner:id,name,email')->latest()->limit(8)->get();
        $pendingPayments = BillingPayment::query()->with(['organization:id,name', 'subscription.plan:id,name'])->where('status', 'pending')->latest()->limit(6)->get();
        return view('platform.dashboard', compact('stats', 'recentOrganizations', 'pendingPayments'));
    }
}
