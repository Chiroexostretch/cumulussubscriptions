<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\EventHandlers;

use Config;
use Carbon\Carbon;
use Responsiv\Pay\Models\Invoice;
use Initbiz\InitDry\Classes\Helpers;
use Initbiz\CumulusCore\Models\Cluster;
use Responsiv\Currency\Models\Currency;
use Initbiz\CumulusCore\Controllers\Clusters;
use Initbiz\CumulusSubscriptions\Models\Subscription;

class ClusterHandler
{
    public function subscribe($event)
    {
        $this->extendClusterModel($event);
        $this->extendClustersController($event);
    }

    public function extendClusterModel($event)
    {
        Cluster::extend(function ($model) {
            $model->hasOne['subscription'] = [
                Subscription::class,
                'table' => 'initbiz_cumulussubscriptions_subscriptions',
            ];

            $model->hasMany['invoices'] = [
                Invoice::class,
                'table' => 'responsiv_pay_invoices',
                'key' => 'ic_cluster_id',
            ];

            $model->addDynamicMethod('makeInvoice', function () use ($model) {
                $invoice = new Invoice();
                if ($user = Helpers::getUser()) {
                    $invoice = Invoice::makeForUser($user);
                }

                $invoice->ic_cluster_id = $model->id;
                $invoice->company = $model->name;
                $invoice->street_addr = $model->thoroughfare;
                $invoice->city = $model->city;
                $invoice->zip = $model->postal_code;
                $invoice->country_id = $model->country_id;
                $invoice->vat_id = $model->tax_number;
                $invoice->sent_at = Carbon::now();
                $invoice->currency = $model->currency;
                $days = Config::get('initbiz.cumulussubscriptions::invoices.due_days', 14);
                $invoice->due_at = Carbon::now()->addDays($days);

                return $invoice;
            });

            $model->addDynamicMethod('getDefaultCurrencyOptions', function () use ($model) {
                $emptyOption = [
                    '' => 'initbiz.cumulussubscriptions::lang.cluster.default_currency_empty',
                ];

                return $emptyOption + Currency::listAvailable();
            });

            $model->addDynamicMethod('getCurrencyAttribute', function () use ($model) {
                return $model->attributes['default_currency'] ?? (Currency::getPrimary())->currency_code;
            });
        });
    }

    public function extendClustersController($event)
    {
        Clusters::extendFormFields(function ($form, $model, $context) {
            if (!$model instanceof Cluster) {
                return;
            }
            $form->removeField('plan');

            $form->addSecondaryTabFields([
                'plan' => [
                    'comment'   => 'initbiz.cumulussubscriptions::lang.cluster.plan_comment',
                    'commentHtml' => true,
                    'type'   => 'section',
                ],
                'subscription' => [
                    'label'   => 'initbiz.cumulussubscriptions::lang.cluster.subscription_partial_label',
                    'type'   => 'partial',
                    'path'  => '$/initbiz/cumulussubscriptions/controllers/subscriptions/_subscription_info.htm',
                ],
            ]);

            $form->addTabFields([
                'default_currency' => [
                    'label' => 'initbiz.cumulussubscriptions::lang.cluster.default_currency',
                    'span' => 'auto',
                    'type' => 'dropdown',
                    'tab' => 'initbiz.cumuluscore::lang.cluster.accounting_details_tab',
                ]
            ]);
        });
    }
}
