<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Tests\Unit\Models;

use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Responsiv\Currency\Models\Currency;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusSubscriptions\Tests\Classes\SubscriptionsTestCase;

class SubscriptionTest extends SubscriptionsTestCase
{
    public function testProlong()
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

        // By default cluster is getting subscription for one year - taken from plan
        $subscription = Subscription::createShort($cluster, $plan);
        $yearLater = Carbon::now()->addYears(1)->format('d-m-Y');
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($yearLater, $subscriptionEndDate);

        // Override prolong period to tomorrow
        $tomorrow = Carbon::now()->addDays(1)->format('d-m-Y');
        $subscription->prolongTo($tomorrow);
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($tomorrow, $subscriptionEndDate);

        // Prolong for a day, technically to day after tomorrow now
        $dayAfterTomorrow = Carbon::now()->addDays(2)->format('d-m-Y');
        $subscription->prolong(1, 'days');
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($dayAfterTomorrow, $subscriptionEndDate);

        // Prolong using plan, this plan has 1 year default period
        $yearProlong = Carbon::now()->addDays(2)->addYears(1)->format('d-m-Y');
        $subscription->prolongPlan();
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($yearProlong, $subscriptionEndDate);
    }

    public function testOverrideCurrentPlan()
    {
        $free = new Plan();
        $free->name = 'Free';
        $free->slug = 'free';
        $free->is_registration_allowed = true;
        $free->is_trial = true;
        $free->is_expiring = false;
        $free->is_paid = false;
        $free->save();

        $currency = Currency::where('currency_code', 'PLN')->first();

        $bronze = new Plan();
        $bronze->name = 'Bronze';
        $bronze->slug = 'bronze';
        $bronze->is_registration_allowed = false;
        $bronze->is_trial = false;
        $bronze->is_expiring = true;
        $bronze->plan_id_after_expiry = $free->id;
        $bronze->expiring_count = 1;
        $bronze->expiring_period = 'years';
        $bronze->is_paid = true;
        $bronze->amount = 15000; // 150 PLN
        $bronze->currency_id = $currency->id;
        $bronze->save();

        $silver = new Plan();
        $silver->name = 'Silver';
        $silver->slug = 'silver';
        $silver->is_registration_allowed = false;
        $silver->is_trial = false;
        $silver->is_expiring = true;
        $silver->plan_id_after_expiry = $free->id;
        $silver->expiring_count = 1;
        $silver->expiring_period = 'years';
        $silver->is_paid = true;
        $silver->amount = 25000;
        $silver->currency_id = $currency->id;
        $silver->save();

        $gold = new Plan();
        $gold->name = 'Gold';
        $gold->slug = 'gold';
        $gold->is_registration_allowed = false;
        $gold->is_trial = false;
        $gold->is_expiring = true;
        $gold->plan_id_after_expiry = $free->id;
        $gold->expiring_count = 1;
        $gold->expiring_period = 'years';
        $gold->is_paid = true;
        $gold->amount = 35000;
        $gold->currency_id = $currency->id;
        $gold->save();

        $cluster = new Cluster();
        $cluster->name = 'Test cluster';
        $cluster->slug = 'test-cluster';
        $cluster->username = 'test-cluster';
        $cluster->plan_id = $free->id;
        $cluster->save();
        $subscription = Subscription::createShort($cluster, $free);
        $subscription->save();

        // Free is not expiring, so subscription cannot be expiring neither
        $this->assertFalse($subscription->is_expiring);

        // Bronze is expiring, so after applying it, subscription should be expiring, too
        $subscription->overrideCurrentPlan($bronze);
        $this->assertTrue($subscription->is_expiring);
        $yearLater = Carbon::now()->addYears(1)->format('d-m-Y');
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($yearLater, $subscriptionEndDate);

        $subscription->overrideCurrentPlan($silver);
        $twoYearsLater = Carbon::now()->addYears(2)->format('d-m-Y');
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($twoYearsLater, $subscriptionEndDate);

        // Test if disabling summing dates works as expected
        $subscription->overrideCurrentPlan($gold, false);
        $subscriptionEndDate = $subscription->ends_at->format('d-m-Y');
        $this->assertEquals($yearLater, $subscriptionEndDate);
    }

    public function testEndsIn()
    {
        $subscription = new Subscription();
        $subscription->is_expiring = true;
        $subscription->starts_at = Carbon::now();
        $subscription->ends_at = Carbon::now()->addDays(3);
        $this->assertEquals(true, $subscription->endsIn(3));
        $this->assertEquals(true, $subscription->endsIn(4));
        $this->assertEquals(false, $subscription->endsIn(2));
    }

    public function testTillEnd()
    {
        $subscription = new Subscription();
        $subscription->is_expiring = true;
        $subscription->starts_at = Carbon::now();

        $subscription->ends_at = Carbon::now()->subDay();
        $this->assertEquals(-2, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->subHour();
        $this->assertEquals(-1, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now();
        $this->assertEquals(-1, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->addSecond();
        $this->assertEquals(1, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->addDay();
        $this->assertEquals(1, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->addDay()->addSecond();
        $this->assertEquals(2, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->addDays(3);
        $this->assertEquals(3, $subscription->tillEnd());

        $subscription->ends_at = Carbon::now()->addDays(3)->addSecond();
        $this->assertEquals(4, $subscription->tillEnd());

        $this->assertEquals(1, $subscription->tillEnd('years'));
        $subscription->ends_at = Carbon::now()->addYears(3);
        $this->assertEquals(3, $subscription->tillEnd('years'));
        $subscription->ends_at = Carbon::now()->addYears(3)->addDay();
        $this->assertEquals(4, $subscription->tillEnd('years'));
    }

    public function testEndingIn()
    {
        $plan = new Plan();
        $plan->name = 'Free';
        $plan->slug = 'free';
        $plan->is_registration_allowed = true;
        $plan->is_trial = true;
        $plan->is_expiring = false;
        $plan->is_paid = false;
        $plan->save();

        $cluster = new Cluster();
        $cluster->name = 'Test cluster';
        $cluster->slug = 'test-cluster';
        $cluster->username = 'test-cluster';
        $cluster->plan_id = $plan->id;
        $cluster->save();

        $subscription = new Subscription();
        $subscription->is_expiring = true;
        $subscription->is_active = true;
        $subscription->cluster_id = $cluster->id;
        $subscription->plan_id = $plan->id;
        $subscription->starts_at = Carbon::now();
        $subscription->ends_at = Carbon::now()->addDays(3);
        $subscription->save();

        $this->assertEquals(0, Subscription::endingIn(2)->count());
        $this->assertEquals(1, Subscription::endingIn(3)->count());
        $this->assertEquals(1, Subscription::endingIn(4)->count());

        $this->assertEquals(0, Subscription::endingInExactly(2)->count());
        $this->assertEquals(1, Subscription::endingInExactly(3)->count());
        $this->assertEquals(0, Subscription::endingInExactly(4)->count());
    }
}
