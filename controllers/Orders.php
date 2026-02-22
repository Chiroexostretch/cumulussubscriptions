<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Controllers;

use Db;
use Redirect;
use BackendMenu;
use Backend\Classes\Controller;
use Backend\Facades\BackendAuth;
use Initbiz\CumulusSubscriptions\Models\Order;

/**
 * Orders Back-end Controller
 */
class Orders extends Controller
{
    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController',
    ];

    public $requiredPermissions = ['initbiz.cumulussubscriptions.access_orders'];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    /**
     * @var string HTML body tag class
     */
    public $bodyClass = 'compact-container';

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Initbiz.CumulusCore', 'cumulus-main-menu', 'cumulus-side-menu-orders');

        $this->addJs('/plugins/initbiz/cumulussubscriptions/assets/js/ordersummary.js');
    }

    public function onRefreshSummary()
    {
        $orderData = post('Order');
        if (empty($orderData)) {
            return;
        }

        $clusterId = $orderData['cluster'];

        if (
            empty($clusterId) ||
            empty($orderData['type'])
        ) {
            return;
        }

        $orderData['cluster_id'] = $clusterId;

        $order = Order::fromArray($orderData);
        $orderType = $order->getOrderType();

        return ['#order-summary' => $orderType->renderBackendSummary()];
    }

    public function onMarkAsPaidAndApply()
    {
        Db::transaction(function () {
            $backendUser = BackendAuth::getUser();

            $orderId = post('orderId');
            $order = Order::find($orderId);
            $order->invoice->submitManualPayment("Admin: " . $backendUser->email);
        });

        return Redirect::refresh();
    }

    public function update($recordId = null, $context = null)
    {
        $order = Order::with('invoice')->find($recordId);

        $this->vars['invoice'] = $order->invoice;

        return $this->asExtension('FormController')->update($recordId, $context);
    }

    public function formExtendFields($formWidget)
    {
        $order = new Order();

        $fields = [];
        foreach ($order->getRegisteredOrderTypes() as $code => $orderTypeClass) {
            $orderType = new $orderTypeClass($order);
            foreach ($orderType->getAdditionalDataFields() as $key => $def) {
                $fields['additional_data[' . $key . ']'] = [
                    'tab' => 'Additional data',
                    'trigger' => [
                        'action' => 'show',
                        'field' => 'type',
                        'condition' => 'value[' . $code . ']',
                    ]
                ] + $def;
            }
        }

        $formWidget->addTabFields($fields);
    }
}
