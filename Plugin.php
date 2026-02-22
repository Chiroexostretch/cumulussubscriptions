<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions;

use Event;
use System\Classes\PluginBase;
use Initbiz\CumulusSubscriptions\Classes\SubscriptionsOperator;

/**
 * CumulusSubscriptions Plugin
 */
class Plugin extends PluginBase
{
    /**
     * @var array Plugin dependencies
     */
    public $require = [
        'Responsiv.Currency',
        'Responsiv.Pay',
        'Initbiz.Money',
        'RainLab.User',
        'RainLab.Notify',
        'Initbiz.InitDry',
        'RainLab.Location',
        'RainLab.UserPlus',
        'Initbiz.CumulusCore',
        'Initbiz.CumulusRoles',
    ];

    public function __construct($app)
    {
        \Illuminate\Database\Connection::resolverFor('sqlite', function ($connection, $database, $prefix, $config) {
            return new \Initbiz\InitDry\Database\Connections\SQLiteLegacyConnection($connection, $database, $prefix, $config);
        });

        return parent::__construct($app);
    }

    public function boot()
    {
        Event::subscribe(\Initbiz\CumulusSubscriptions\EventHandlers\InvoiceHandler::class);
        Event::subscribe(\Initbiz\CumulusSubscriptions\EventHandlers\BackendHandler::class);
        Event::subscribe(\Initbiz\CumulusSubscriptions\EventHandlers\ClusterHandler::class);
        Event::subscribe(\Initbiz\CumulusSubscriptions\EventHandlers\PlanHandler::class);
        Event::subscribe(\Initbiz\CumulusSubscriptions\EventHandlers\CumulusHandler::class);
    }

    public function registerSchedule($schedule)
    {
        $schedule->call(function () {
            SubscriptionsOperator::processExpiredSubscriptions();
        })->dailyAt("1:00");
        //})->everyMinute();

        $schedule->call(function () {
            Event::fire('initbiz.cumulussubscriptions.findStartedSubscriptions');
            Event::fire('initbiz.cumulussubscriptions.findExpiringSubscriptions');
        })->dailyAt("10:00");
    }

    public function registerComponents()
    {
        return [
            \Initbiz\CumulusSubscriptions\Components\SubscriptionManage::class => 'subscriptionManage',
            \Initbiz\CumulusSubscriptions\Components\OrderList::class => 'orderList',
            \Initbiz\CumulusSubscriptions\Components\CreateOrder::class => 'createOrder',
            \Initbiz\CumulusSubscriptions\Components\InvoiceDetails::class => 'invoiceDetails',
        ];
    }

    public function registerCumulusFeatures()
    {
        return [
            'initbiz.cumulussubscriptions.manage_subscription' => [
                'name' => 'initbiz.cumulussubscriptions::lang.features.manage_subscription',
                'description' => 'initbiz.cumulussubscriptions::lang.features.manage_subscription_desc',
            ],
        ];
    }

    public function registerCumulusSettings()
    {
        return [
            'subscriptionManage' => [
                'tab' => 'initbiz.cumulussubscriptions::lang.settings.manage_subscription',
                'permissions' => 'initbiz.cumulussubscriptions.manage_subscription',
            ],
            'orderList' => [
                'tab' => 'initbiz.cumulussubscriptions::lang.settings.order_list',
                'permissions' => 'initbiz.cumulussubscriptions.manage_subscription',
            ],
        ];
    }

    public function registerCumulusAnnouncerTypes()
    {
        return [
            \Initbiz\CumulusSubscriptions\AnnouncerTypes\SubscriptionEndingAnnouncerType::class,
            \Initbiz\CumulusSubscriptions\AnnouncerTypes\PaymentFailedAnnouncerType::class,
            \Initbiz\CumulusSubscriptions\AnnouncerTypes\PlanChangedAnnouncerType::class,
            \Initbiz\CumulusSubscriptions\AnnouncerTypes\PlanProlongAnnouncerType::class,
        ];
    }

    public function registerCumulusOrderTypes()
    {
        return [
            'prolong' => \Initbiz\CumulusSubscriptions\OrderTypes\ProlongOrderType::class,
            'upgrade' => \Initbiz\CumulusSubscriptions\OrderTypes\UpgradeOrderType::class,
        ];
    }
}
