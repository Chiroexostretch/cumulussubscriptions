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

class UpgradeOrderTypeTest extends SubscriptionsTestCase
{
    public function testUpgradeOrderType()
    {
        $free = new Plan();
        $free->name = 'Free';
        $free->slug = 'free';
        $free->is_registration_allowed = true;
        $free->is_trial = true;
        $free->is_expiring = false;
        $free->is_paid = false;
        $free->save();

        $standard = new Plan();
        $standard->name = 'Standard';
        $standard->slug = 'standard';
        $standard->is_registration_allowed = false;
        $standard->is_trial = false;
        $standard->is_expiring = true;
        $standard->plan_id_after_expiry = $free->id;
        $standard->expiring_count = 1;
        $standard->expiring_period = 'years';
        $standard->is_paid = true;
        // 150 PLN
        $currency = Currency::where('currency_code', 'PLN')->first();
        $standard->amount = 15000;
        $standard->currency_id = $currency->id;
        $standard->save();

        $extra = new Plan();
        $extra->name = "Extra";
        $extra->slug = "extra";
        $extra->is_registration_allowed = false;
        $extra->is_trial = false;
        $extra->is_expiring = true;
        $extra->plan_id_after_expiry = $free->id;
        $extra->expiring_count = 1;
        $extra->expiring_period = 'years';
        $extra->is_paid = true;
        $extra->amount = 25000;
        $extra->currency_id = $currency->id;
        $extra->save();

        $free->related_plans()->sync([
            $standard->id => ['relation' => 'upgrade'],
            $extra->id => ['relation' => 'upgrade'],
        ]);

        $cluster = new Cluster();
        $cluster->name = 'Test cluster';
        $cluster->slug = 'test-cluster';
        $cluster->username = 'test-cluster';
        $cluster->plan_id = $standard->id;
        $cluster->save();

        Subscription::createShort($cluster, $free);

        $order = new Order();
        $order->type = 'upgrade';
        $order->cluster_id = $cluster->id;
        $order->plan_id = $standard->id;
        $orderType = $order->getOrderType();
        $order->price = $orderType->calculatePrice();

        $this->assertEquals(15000, $order->price['amount']);

        $this->assertEquals(true, $orderType->isApplicable());

        $this->assertEquals(2, $orderType->getRelatedPlans()->count());
        $this->assertEquals($standard->id, $orderType->getRelatedPlans()->first()->id);

        $this->assertEquals($standard->id, $orderType->getDefaultPlan()->id);

        $this->assertEquals('Test cluster upgrades Free plan to Standard', $orderType->getOrderDescription());

        $order->apply();
        $yearFromNow = Carbon::now()->addYear();
        $subscription = Subscription::where('cluster_id', $cluster->id)->first();
        $this->assertEquals($yearFromNow->format('Y-m-d'), $subscription->ends_at->format('Y-m-d'));

        $clusterWithPlan = Cluster::with('plan')->first();
        $this->assertEquals($standard->slug, $clusterWithPlan->plan->slug);

        $order = new Order();
        $order->type = 'upgrade';
        $order->cluster_id = $cluster->id;
        $order->plan_id = $extra->id;
        $orderType = $order->getOrderType();
        $order->price = $orderType->calculatePrice();

        // For upgrade from standard to extra, the price is going to be slightly more than 10000
        // as 10000 is the difference of the price between these two plans
        // It's hard to say how much, but it's enough to ensure that it's less than full price of extra
        $this->assertLessThan(25000, $order->price['amount']);
        $this->assertGreaterThan(10000, $order->price['amount']);
    }
}
