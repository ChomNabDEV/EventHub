<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::query()->withCount('subscriptions')->orderBy('sort_order')->get();
        return view('platform.plans.index', compact('plans'));
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['required', 'string', 'size:3'],
            'max_events' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'max_members' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        $data['is_active'] = $request->boolean('is_active');
        $plan->update($data);
        return back()->with('success', 'Subscription plan updated.');
    }
}
