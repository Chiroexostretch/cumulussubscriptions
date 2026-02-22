<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Tests\Unit\Classes;

use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Responsiv\Currency\Models\Currency;
use Initbiz\CumulusSubscriptions\Models\Order;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusSubscriptions\Tests\Classes\SubscriptionsTestCase;

class ProlongOrderTypeTest extends SubscriptionsTestCase
{
    public function testProlongOrderType()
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
        $plan->name = 'Standard';
        $plan->slug = 'standard';
        $plan->is_registration_allowed = false;
        $plan->is_trial = false;
        $plan->is_expiring = true;
        $plan->plan_id_after_expiry = $free->id;
        $plan->expiring_count = 1;
        $plan->expiring_period = 'years';
        $plan->is_paid = true;
        // 150 PLN
        $currency = Currency::where('currency_code', 'PLN')->first();
        $plan->amount = 15000;
        $plan->currency_id = $currency->id;
        $plan->save();

        $cluster = new Cluster();
        $cluster->name = 'Test cluster';
        $cluster->slug = 'test-cluster';
        $cluster->username = 'test-cluster';
        $cluster->plan_id = $plan->id;
        $cluster->save();

        Subscription::createShort($cluster, $plan);

        $order = new Order();
        $order->type = 'prolong';
        $order->cluster_id = $cluster->id;
        $order->plan_id = $plan->id;
        $orderType = $order->getOrderType();
        $order->price = $orderType->calculatePrice();

        $this->assertEquals(15000, $order->price['amount']);

        $this->assertEquals(true, $orderType->isApplicable());

        $this->assertEquals(1, $orderType->getRelatedPlans()->count());
        $this->assertEquals($plan->id, $orderType->getRelatedPlans()->first()->id);

        $this->assertEquals($plan->id, $orderType->getDefaultPlan()->id);

        $this->assertEquals('Test cluster prolongs Standard plan', $orderType->getOrderDescription());

        $order->apply();
        // It's two years, because the cluster already had subscription
        // active for one year and now they're prolonging it for another one
        $twoYearsFromNow = Carbon::now()->addYears(2);
        $subscription = Subscription::where('cluster_id', $cluster->id)->first();
        $this->assertEquals($twoYearsFromNow->format('Y-m-d'), $subscription->ends_at->format('Y-m-d'));
    }
}
