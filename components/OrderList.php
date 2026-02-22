<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Components;

use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Responsiv\Pay\Models\Invoice;
use Initbiz\CumulusSubscriptions\Models\Order;

class OrderList extends ComponentBase
{
    use \Initbiz\CumulusCore\Traits\CumulusComponentProperties;

    public $orders;

    public function componentDetails()
    {
        return [
            'name'        => 'initbiz.cumulussubscriptions::lang.order_list_component.name',
            'description' => 'initbiz.cumulussubscriptions::lang.order_list_component.description'
        ];
    }

    public function defineProperties()
    {
        return $this->defineClusterUniq() + [
            'invoicePage' => [
                'title' => 'initbiz.cumulussubscriptions::lang.order_list_component.invoice_page',
                'type'  => 'dropdown',
            ],
            'payPage' => [
                'title' => 'initbiz.cumulussubscriptions::lang.order_list_component.pay_page',
                'type'  => 'dropdown',
            ],
        ];
    }

    public function getInvoicePageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getPayPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $this->orders = Order::with('invoice.status')->clusterIdFiltered()->orderBy('created_at', 'desc')->get();
    }

    public function getInvoicePageUrl(Invoice $invoice)
    {
        return Page::url($this->property('invoicePage'), ['hash' => $invoice->hash]);
    }

    public function getPayPageUrl(Invoice $invoice)
    {
        return Page::url($this->property('payPage'), ['hash' => $invoice->hash]);
    }
}
