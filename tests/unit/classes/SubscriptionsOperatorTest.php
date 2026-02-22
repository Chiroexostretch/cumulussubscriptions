<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Tests\Unit\Classes;

use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusSubscriptions\Classes\SubscriptionsOperator;
use Initbiz\CumulusSubscriptions\Tests\Classes\SubscriptionsTestCase;

class SubscriptionsOperatorTest extends SubscriptionsTestCase
{
    public function testProcessExpiredSubscriptions()
    {
        $free = new Plan();
        $free->name = 'Free';
        $free->slug = 'free';
        $free->is_registration_allowed = true;
        $free->is_trial = true;
        $free->is_expiring = false;
        $free->is_paid = false;
        $free->save();

        $plan = new Plan();
        $plan->name = 'Plan';
        $plan->slug = 'plan';
        $plan->is_registration_allowed = false;
        $plan->is_trial = false;
        $plan->is_expiring = true;
        $plan->plan_id_after_expiry = $free->id;
        $plan->expiring_count = 1;
        $plan->expiring_period = 'months';
        $plan->is_paid = false;
        $plan->save();

        $cluster = new Cluster();
        $cluster->name = 'Test cluster';
        $cluster->slug = 'test-cluster';
        $cluster->username = 'test-cluster';
        $cluster->plan_id = $plan->id;
        $cluster->save();

        $subscription = Subscription::createShort($cluster, $plan);
        $subscription->save();

        // Did nothing to not expired ones
        SubscriptionsOperator::processExpiredSubscriptions();
        $this->assertEquals($plan->id, $cluster->plan_id);

        $subscription->ends_at = Carbon::now()->subSecond();
        $subscription->save();
        SubscriptionsOperator::processExpiredSubscriptions();
        $cluster = Cluster::find($cluster->id);
        $this->assertEquals($free->id, $cluster->plan_id);
    }
}
