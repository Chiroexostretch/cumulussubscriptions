<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Components;

use Redirect;
use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\CumulusSubscriptions\Models\Order;
use Initbiz\CumulusSubscriptions\OrderTypes\OrderTypeBase;

class SubscriptionManage extends ComponentBase
{
    use \Initbiz\CumulusCore\Traits\CumulusComponentProperties;

    public $plan;
    public $subscription;
    public $orderTypes;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulussubscriptions::lang.subscription_manage_component.name',
            'description' => 'initbiz.cumulussubscriptions::lang.subscription_manage_component.description'
        ];
    }

    public function defineProperties()
    {
        return $this->defineClusterUniq() + [
            'createOrderPage' => [
                'title'       => 'initbiz.cumulussubscriptions::lang.subscription_manage_component.create_page',
                'description' => 'initbiz.cumulussubscriptions::lang.subscription_manage_component.create_page_desc',
                'type'        => 'dropdown',
            ],
        ];
    }

    public function getCreateOrderPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $order = $this->makeOrder();

        $cluster = Helpers::getCluster();
        $this->plan = $cluster->plan()->first();
        $this->subscription = $cluster->subscription()->first();
        $this->orderTypes = $order->getOrderTypes();
    }

    public function onRefreshForm()
    {
        $orderTypeCode = post('order_type');
        $newPlan = post('new_plan');

        $order = $this->makeOrder();

        $order->type = $orderTypeCode;
        if (!empty($newPlan)) {
            $plan = Plan::where('slug', $newPlan)->first();
            $order->plan_id = $plan->id;
        }

        $orderType = $order->getOrderType();
        $additionalVars = $orderType->getFormVars(post());

        $renderedForm = $this->renderForm($orderType, $additionalVars);

        return ['#' . $this->alias . '-prepare-order-form' => $renderedForm];
    }

    public function onRedirectToCreateOrder()
    {
        $orderTypeCode = post('order_type');

        $order = $this->makeOrder();

        $order->type = $orderTypeCode;
        $orderType = $order->getOrderType();

        $pageUrl = Page::Url($this->property('createOrderPage'));
        $pageUrl .= '?type=' . $orderType->getCode();

        $queryParams = $orderType->getQueryParams(post());
        if (!empty($queryParams)) {
            $pageUrl .= "&" . http_build_query($queryParams);
        }

        return Redirect::to($pageUrl);
    }

    public function renderForm(OrderTypeBase $orderType, array $additionalVars = [])
    {
        $data = [
            'orderType' => $orderType,
        ] + $additionalVars;

        return $this->renderPartial('@' . $orderType->getCode() . '_form.htm', $data);
    }

    public function makeOrder()
    {
        $cluster = Helpers::getCluster();
        $plan = $cluster->plan()->first();

        $order = new Order();
        $order->cluster_id = $cluster->id;
        $order->plan_id = $plan->id;

        return $order;
    }
}
