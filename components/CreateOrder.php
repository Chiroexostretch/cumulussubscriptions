<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Components;

use Redirect;
use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusSubscriptions\Models\Order;

class CreateOrder extends ComponentBase
{
    use \Initbiz\CumulusCore\Traits\CumulusComponentProperties;

    /**
     * Order
     *
     * @var Order
     */
    public $order;

    /**
     * Array of query params from URL, will be sent with AJAX handlers, too
     *
     * @var array
     */
    public $queryParams;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulussubscriptions::lang.create_order_component.name',
            'description' => 'initbiz.cumulussubscriptions::lang.create_order_component.description'
        ];
    }

    public function defineProperties()
    {
        return $this->defineClusterUniq() + [
            'redirectFailedPage' => [
                'title'       => 'initbiz.cumulussubscriptions::lang.create_order_component.redirect_failed_page',
                'type'        => 'dropdown',
            ],
            'redirectPaymentPage' => [
                'title'       => 'initbiz.cumulussubscriptions::lang.create_order_component.redirect_payment_page',
                'type'        => 'dropdown',
            ],
        ];
    }

    public function getRedirectFailedPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getRedirectPaymentPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        try {
            $this->order = $this->makeOrder(get());
        } catch (\Throwable $th) {
            $pageUrl = Page::Url($this->property('redirectFailedPage'));
            return Redirect::to($pageUrl);
        }

        $this->queryParams = get();
    }

    public function onCreateOrderAndPay()
    {
        $order = $this->makeOrder(post());
        $order->save();
        $invoice = $order->invoice()->first();

        $url = Page::url($this->property('redirectPaymentPage'), ['hash' => $invoice->hash]);
        return Redirect::to($url);
    }

    /**
     * Make order
     *
     * @param array $additionalData
     * @return Order
     */
    public function makeOrder($additionalData = [])
    {
        $cluster = Helpers::getCluster();
        $plan = $cluster->plan()->first();

        $order = new Order();
        $order->cluster_id = $cluster->id;
        $order->plan_id = $plan->id;

        $order->type = get('type', post('type'));
        if (!empty($additionalData['new_plan'])) {
            $plan = Plan::where('slug', $additionalData['new_plan'])->first();
            $order->plan = $plan;
        }
        $orderType = $order->getOrderType();
        $order->additional_data = $orderType->getAdditionalData($additionalData ?? []);
        $order->calculateTotalPrice();

        return $order;
    }
}
