<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\EventHandlers;

use Responsiv\Pay\Models\Invoice;
use Initbiz\CumulusSubscriptions\Models\Order;

class InvoiceHandler
{
    public function subscribe($event)
    {
        $this->extendInvoiceModel($event);
        $this->payOrderOnInvoicePaid($event);
    }

    public function extendInvoiceModel($event)
    {
        Invoice::extend(function ($model) {
            $model->hasOne['order'] = [
                Order::class,
            ];
        });
    }

    public function payOrderOnInvoicePaid($event)
    {
        $event->listen('responsiv.pay.invoicePaid', function ($invoice) {
            $order = $invoice->order()->first();
            if ($order) {
                $order->markAsPaid();
                $order->apply();
            }
        });
    }
}
