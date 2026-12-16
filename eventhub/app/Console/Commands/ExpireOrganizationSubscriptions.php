<?php

namespace App\Console\Commands;

use App\Models\OrganizationSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOrganizationSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Expire ended organization subscriptions and move organizations to the Free plan.';

    public function handle(): int
    {
        $processed = 0;

        OrganizationSubscription::query()
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use (&$processed): void {
                foreach ($subscriptions as $subscription) {
                    DB::transaction(function () use ($subscription, &$processed): void {
                        $locked = OrganizationSubscription::query()->lockForUpdate()->find($subscription->id);

                        if (! $locked || $locked->status !== 'active' || ! $locked->ends_at || $locked->ends_at->isFuture()) {
                            return;
                        }

                        $locked->update(['status' => 'expired']);
                        $organization = $locked->organization;
                        $hasCurrent = $organization->subscriptions()->whereIn('status', ['active', 'trialing'])->exists();

                        if (! $hasCurrent) {
                            $freePlan = SubscriptionPlan::query()->where('code', 'free')->first();
                            if ($freePlan) {
                                $organization->subscriptions()->create([
                                    'plan_id' => $freePlan->id,
                                    'status' => 'active',
                                    'started_at' => now(),
                                ]);
                            }
                        }

                        $processed++;
                    });
                }
            });

        $this->info("Expired {$processed} subscription(s). Organizations without another active plan were moved to Free.");

        return self::SUCCESS;
    }
}
