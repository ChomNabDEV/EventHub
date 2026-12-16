<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['code' => 'free', 'name' => 'Free', 'description' => 'For trying out EventHub.', 'price' => 0, 'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => 3, 'max_members' => 2, 'features' => ['event_management', 'registration', 'basic_reports'], 'is_active' => true, 'sort_order' => 1],
            ['code' => 'starter', 'name' => 'Starter', 'description' => 'For small teams and regular community events.', 'price' => 9, 'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => 10, 'max_members' => 5, 'features' => ['event_management', 'registration', 'basic_reports', 'csv_export'], 'is_active' => true, 'sort_order' => 2],
            ['code' => 'business', 'name' => 'Business', 'description' => 'For growing organizers and larger event calendars.', 'price' => 29, 'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => 50, 'max_members' => 20, 'features' => ['event_management', 'registration', 'reports', 'csv_export', 'team_management'], 'is_active' => true, 'sort_order' => 3],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'description' => 'For high-volume organizations.', 'price' => 79, 'currency' => 'USD', 'billing_interval' => 'monthly', 'max_events' => null, 'max_members' => null, 'features' => ['all'], 'is_active' => true, 'sort_order' => 4],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }

        $freePlan = SubscriptionPlan::query()->where('code', 'free')->firstOrFail();
        Organization::query()->each(function (Organization $organization) use ($freePlan): void {
            $hasCurrent = $organization->subscriptions()->whereIn('status', ['active', 'trialing'])->exists();
            if (! $hasCurrent) {
                $organization->subscriptions()->create([
                    'plan_id' => $freePlan->id,
                    'status' => 'active',
                    'started_at' => now(),
                ]);
            }
        });

        $this->command?->info('EventHub subscription plans are ready.');
    }
}
