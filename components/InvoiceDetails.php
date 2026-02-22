<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Components;

use Cms\Classes\Page;
use Responsiv\Pay\Models\Invoice;
use Initbiz\CumulusCore\Classes\Helpers;
use Responsiv\Pay\Components\Invoice as InvoiceComponent;

class InvoiceDetails extends InvoiceComponent
{
    use \Initbiz\CumulusCore\Traits\CumulusComponentProperties;

    public function componentDetails()
    {
        return [
            'name'        => 'Invoice Component',
            'description' => 'Allow the cluster to view their invoice by identifier'
        ];
    }

    public function defineProperties()
    {
        return $this->defineClusterUniq() + parent::defineProperties();
    }

    protected function invoice()
    {
        if ($this->invoice !== null) {
            return $this->invoice;
        }

        if (!$hash = $this->property('id')) {
            return null;
        }

        $cluster = Helpers::getCluster();

        $invoice =  Invoice::where('hash', $hash)->where('ic_cluster_id', $cluster->id)->first();

        return $this->invoice = $invoice;
    }

    public function getPayPageUrl(Invoice $invoice)
    {
        return Page::url($this->property('payPage', ['hash' => $invoice->hash]));
    }
}
