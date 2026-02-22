<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\EventHandlers;

use File;
use Yaml;
use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Controllers\Plans;

class PlanHandler
{
    public function subscribe($event)
    {
        $this->extendPlanModel($event);
        $this->extendPlansController($event);
    }

    public function extendPlanModel($event)
    {
        Plan::extend(function ($model) {
            $model->belongsTo['plan_after_expiry'] = [
                Plan::class,
                'table' => 'initbiz_cumuluscore_plans',
                'key' => 'plan_id_after_expiry',
            ];

            $model->moneyFields = [
                'price' => [
                    'amountColumn' => 'amount',
                    'currencyIdColumn' => 'currency_id'
                ]
            ];

            if (!is_array($model->implement) || !in_array('Initbiz.Money.Behaviors.MoneyFields', $model->implement, true)) {
                $model->implement[] = 'Initbiz.Money.Behaviors.MoneyFields';
            }

            /**
             * Clean attributes depending on configuration
             */
            $model->bindEvent('model.beforeSave', function () use ($model) {
                if (!$model->is_paid) {
                    (isset($model->amount)) ? $model->amount = null : null;
                    (isset($model->currency_id)) ? $model->currency_id = null : null;
                }
                if (!$model->is_expiring) {
                    (isset($model->expiring_count)) ? $model->expiring_count = null : null;
                    (isset($model->expiring_period)) ? $model->expiring_period = null : null;
                    (isset($model->plan_id_after_expiry)) ? $model->plan_id_after_expiry = null : null;
                }
            });

            $model->addDynamicMethod('periodInDays', function () use ($model) {
                $count = null;

                if ($model->is_expiring) {
                    $addMethodName = 'add' . studly_case($model->expiring_period);
                    $endDate = Carbon::now()->$addMethodName($model->expiring_count);

                    $count = $endDate->diffInDays(Carbon::now(), true);
                }

                return $count;
            });

            $model->addDynamicMethod('getExpiringCountPeriodAttribute', function () use ($model) {
                $countPeriod = null;

                if ($model->is_expiring) {
                    $countPeriod = $model->expiring_count . " " . $model->expiring_period;
                }

                return $countPeriod;
            });
        });
    }

    public function extendPlansController($event)
    {
        Plans::extendFormFields(function ($widget) {
            if (!$widget->model instanceof Plan) {
                return;
            }

            $configFile = plugins_path('initbiz/cumulussubscriptions/config/plan_subscriptions_form_config.yaml');
            $config = Yaml::parse(File::get($configFile));
            $widget->addTabFields($config);
        });

        Plans::extendListColumns(function ($list, $model) {
            if (!$model instanceof Plan) {
                return;
            }

            $configFile = plugins_path('initbiz/cumulussubscriptions/config/plan_subscriptions_list_config.yaml');
            $config = Yaml::parse(File::get($configFile));
            $list->addColumns($config);
        });
    }
}
