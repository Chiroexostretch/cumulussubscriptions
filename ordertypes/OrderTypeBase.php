<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\OrderTypes;

use Lang;
use Responsiv\Pay\Models\Tax;
use Illuminate\Support\Collection;
use Initbiz\Money\Classes\Helpers;
use Initbiz\CumulusCore\Models\Plan;
use Responsiv\Pay\Models\InvoiceItem;
use Initbiz\CumulusSubscriptions\Models\Order;

abstract class OrderTypeBase
{
    use \System\Traits\ViewMaker;

    /**
     * Order that we're operating on
     *
     * @var Order
     */
    protected $order;

    /**
     * Cluster that's initiating the order
     *
     * @var Cluster
     */
    protected $cluster;

    /**
     * Local cache var to keep cluster with plan eager loaded
     *
     * @var Cluster
     */
    protected $clusterWithPlan;

    /**
     * Plan selected for this order
     *
     * @var Plan
     */
    protected $plan;

    /**
     * Current subscription of the cluster
     *
     * @var Subscription
     */
    protected $subscription;

    public function __construct(Order $order)
    {
        $this->order = $order;
        $this->plan = $order->plan;
    }

    /**
     * Set order that we're operating on
     *
     * @param Order $order Order that we're operating on
     * @return void
     */
    public function setOrder(Order $order): void
    {
        $this->order = $order;
    }

    /**
     * Get unique code within system, slug
     *
     * @return string
     */
    abstract public function getCode(): string;

    /**
     * Return friendly label of this type in lang syntax
     *
     * @return string
     */
    abstract public function getLabel(): string;

    /**
     * Check if this order type can be applied for the given order
     *
     * @return boolean
     */
    abstract public function isApplicable(): bool;

    /**
     * Calculate price - it's **net** amount, taxes are added at later stage
     *
     * @return array in money format: ['amount' => 100, 'currency' => 'USD'] to represent $1
     */
    abstract public function calculatePrice(): array;

    /**
     * Return order description to render users when they select this type
     *
     * @return string
     */
    abstract public function getOrderDescription(): string;

    /**
     * Do whatever this type requires to treat the order as paid
     *
     * @return void
     */
    abstract public function apply(): void;

    /**
     * Get plans that should be rendered to select if this type is applicable
     *
     * @return Collection
     */
    public function getRelatedPlans(): Collection
    {
        return collect();
    }

    /**
     * If related plans are listed - which should be the default one?
     *
     * @return Plan|null
     */
    public function getDefaultPlan(): ?Plan
    {
        return $this->getRelatedPlans()->first();
    }

    public function getPlan()
    {
        if ($this->plan) {
            return $this->plan;
        }

        $plan = $this->order->plan()->first();
        return $this->plan = $plan;
    }

    public function getClusterWithPlan()
    {
        if ($this->clusterWithPlan) {
            return $this->clusterWithPlan;
        }

        $cluster = $this->order->cluster()->with('plan')->first();

        return $this->clusterWithPlan = $cluster;
    }

    public function getCluster()
    {
        if ($this->cluster) {
            return $this->cluster;
        }

        $cluster = $this->order->cluster()->first();
        return $this->cluster = $cluster;
    }

    public function getSubscription()
    {
        if ($this->subscription) {
            return $this->subscription;
        }

        $cluster = $this->getCluster();
        $subscription = $cluster->subscription()->first();

        return $this->subscription = $subscription;
    }

    public function toArray()
    {
        $order = $this->order;
        if (($order->amount ?? 0) === 0) {
            $order->price = $this->calculatePrice();
        }

        return [
            'order' => $order,
            'clusterWithPlan' => $this->getClusterWithPlan(),
            'plan' => $this->getPlan(),
            'subscription' => $this->getSubscription(),
            'vars' => $this->vars,
        ];
    }

    /**
     * Render the summary view for backend user
     *
     * @return string
     */
    public function renderBackendSummary()
    {
        return $this->makePartial('backend_summary', $this->toArray());
    }

    /**
     * Make vars that are rendered to this order type form in the frontend
     *
     * @param array $postData all post sent from the form
     * @return array vars to be added to form view
     */
    public function getFormVars(array $postData = []): array
    {
        unset($postData['_session_key']);
        unset($postData['_token']);
        return $postData;
    }

    public function getQueryParams(array $postData = []): array
    {
        unset($postData['_session_key']);
        unset($postData['_token']);
        return $postData;
    }

    public function makeInvoiceItems(): Collection
    {
        $tax = Tax::getDefault();
        $items = collect();
        $item = new InvoiceItem();
        $item->description = $this->getOrderDescription();
        $item->quantity = 1;
        // unit price
        $price = Helpers::formatAmountDotBoth($this->calculatePrice());
        $item->price = $price;
        // unit price * quantity
        $item->subtotal = $price;
        $item->tax_class_id = $tax->id;
        $items->push($item);
        return $items;
    }

    public function getAdditionalDataFields(): array
    {
        return [];
    }

    public function getAdditionalData(array $postData = []): array
    {
        unset($postData['_session_key']);
        unset($postData['_token']);
        return $postData;
    }
}
