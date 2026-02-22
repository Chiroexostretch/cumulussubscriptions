<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Classes;

use Event;
use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusSubscriptions\Models\Subscription;

class SubscriptionsOperator
{
    public static function processExpiredSubscriptions()
    {
        $expiredSubscriptions = Subscription::active()->expired()->get();

        Event::fire('initbiz.cumulussubscriptions.beforeProcessingExpiredSubscriptions', [&$expiredSubscriptions]);

        foreach ($expiredSubscriptions as $subscription) {
            $planToChange = Plan::find($subscription->plan_id_after_expiry);

            $subscription->plan_id = $planToChange->id;
            $subscription->is_expiring = $planToChange->is_expiring;
            $subscription->ends_at = null;
            $subscription->plan_id_after_expiry = null;

            if ($planToChange->is_expiring) {
                $subscription->plan_id_after_expiry = $planToChange->plan_id_after_expiry;

                $addMethodName = 'add' . studly_case($planToChange->expiring_period);
                // It has expired today, so add the periods to today's date
                $expiringDate = Carbon::now()->$addMethodName($planToChange->expiring_count);

                $subscription->ends_at = $expiringDate;
            }

            $subscription->save();
        }
    }
}
