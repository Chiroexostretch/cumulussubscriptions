<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\OrderTypes;

use Db;
use Lang;
use Event;
use Carbon\Carbon;
use Brick\Money\Money;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Initbiz\CumulusCore\Models\Plan;
use Responsiv\Currency\Models\Currency;

class UpgradeOrderType extends OrderTypeBase
{
    public function getCode(): string
    {
        return 'upgrade';
    }

    public function getLabel(): string
    {
        return 'initbiz.cumulussubscriptions::lang.order_types.upgrade_label';
    }

    public function isApplicable(): bool
    {
        $cluster = $this->getClusterWithPlan();
        return ($cluster->plan->plansToUpgrade()->count() > 0);
    }

    public function getRelatedPlans(): Collection
    {
        $cluster = $this->getClusterWithPlan();
        return $cluster->plan->plansToUpgrade();
    }

    public function getOrderDescription(): string
    {
        $cluster = $this->getClusterWithPlan();
        $plan = $this->getPlan();

        if (!$cluster || !$plan) {
            return Lang::get($this->getLabel());
        }

        $langParams = [
            'clusterName' => $cluster->name,
            'planName' => $cluster->plan->name,
            'newPlanName' => $plan->name,
        ];

        return Lang::get('initbiz.cumulussubscriptions::lang.order_types.upgrade_order_description', $langParams);
    }

    public function apply(): void
    {
        Db::transaction(function () {
            $subscription = $this->getSubscription();
            $cluster = $this->getClusterWithPlan();
            $newPlan = $this->getPlan();

            if ($newPlan->is_expiring && !$cluster->plan->is_expiring) {
                $addMethodName = 'add' . studly_case($newPlan->expiring_period);
                $expiringDate = Carbon::now()->$addMethodName($newPlan->expiring_count);

                $subscription->prolongTo($expiringDate->format('d-m-Y'));
            }

            $subscription->overrideCurrentPlan($newPlan, false);
        });
    }

    public function calculatePrice(): array
    {
        $plan = $this->getPlan();

        if (!$plan || !$plan->is_paid) {
            return [
                'amount' => 0,
                'currency' => Currency::getPrimary()->currency_code,
            ];
        }

        $currency = Currency::find($plan->currency_id);
        $cluster = $this->getClusterWithPlan();
        $currentPlan = $cluster->plan;
        $currentAmount = (int) $currentPlan->amount ?? 0;
        $newAmount = (int) $this->getPlan()->amount ?? 0;
        $amount = ($newAmount - $currentAmount) ?? 0;

        $subscription = $this->getSubscription();
        if ($subscription->ends_at && $plan->is_expiring && !$currentPlan->is_trial) {
            $days = $subscription->tillEnd();
            $money = Money::ofMinor($amount, $currency->currency_code);
            $amount = $money
                ->toRational()
                // Get cost per day
                ->dividedBy($plan->periodInDays())
                // Multiply by the number of days
                ->multipliedBy($days)
                ->to($money->getContext(), RoundingMode::HALF_UP)
                ->getUnscaledAmount()
                ->toInt();
        }

        $price = [
            'amount' => $amount,
            'currency' => $currency->currency_code,
        ];

        Event::fire('initbiz.cumulussubscriptions.calculateUpgradePrice', [&$price, $this]);

        return $price;
    }

    /**
     * @inheritDoc
     */
    public function getFormVars(array $postData = []): array
    {
        if (!isset($postData['new_plan'])) {
            return [];
        }

        $plan = Plan::where('slug', $postData['new_plan'])->first();

        return [
            'newPlan' => $plan
        ];
    }

    /**
     * @inheritDoc
     */
    public function getQueryParams(array $postData = []): array
    {
        if (!isset($postData['new_plan'])) {
            return [];
        }

        $plan = Plan::where('slug', $postData['new_plan'])->first();

        return [
            'new_plan' => $plan->slug
        ];
    }
}
