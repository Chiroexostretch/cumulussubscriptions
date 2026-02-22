<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\OrderTypes;

use Lang;
use Event;
use Illuminate\Support\Collection;
use Initbiz\CumulusCore\Models\Plan;
use Responsiv\Currency\Models\Currency;

class ProlongOrderType extends OrderTypeBase
{
    public function getCode(): string
    {
        return 'prolong';
    }

    public function getLabel(): string
    {
        return 'initbiz.cumulussubscriptions::lang.order_types.prolong_label';
    }

    public function isApplicable(): bool
    {
        $cluster = $this->getClusterWithPlan();
        return ($cluster->plan->is_expiring && !$cluster->plan->is_trial);
    }

    /**
     * Calculate price
     *
     * @return array in money format: ['amount' => 100, 'currency' => 'USD'] to represent $1
     */
    public function calculatePrice(): array
    {
        $cluster = $this->getClusterWithPlan();
        $currency = Currency::find($cluster->plan->currency_id ?? 0) ?? Currency::getPrimary();

        $zero = [
            'amount' => 0,
            'currency' => $currency->currency_code,
        ];

        $price = $this->getClusterWithPlan()->plan->price ?? $zero;

        Event::fire('initbiz.cumulussubscriptions.calculateProlongPrice', [&$price, $this]);

        return $price;
    }

    public function getRelatedPlans(): Collection
    {
        return collect([$this->getClusterWithPlan()->plan]);
    }

    public function getDefaultPlan(): ?Plan
    {
        $cluster = $this->getClusterWithPlan();
        return $cluster->plan;
    }

    public function getOrderDescription(): string
    {
        $cluster = $this->getCluster();
        $plan = $this->getPlan();

        if (!$cluster || !$plan) {
            return Lang::get($this->getLabel());
        }

        $langParams = [
            'clusterName' => $cluster->name,
            'planName' => $plan->name,
        ];

        return Lang::get('initbiz.cumulussubscriptions::lang.order_types.prolong_order_description', $langParams);
    }

    public function apply(): void
    {
        $subscription = $this->getSubscription();
        $subscription->prolongPlan();
    }
}
