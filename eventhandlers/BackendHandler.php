<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\EventHandlers;

use App;
use Backend;

class BackendHandler
{
    public function subscribe($event)
    {
        if (App::runningInBackend()) {
            $this->addBackendNavigation($event);
        }
    }

    protected function addBackendNavigation($event)
    {
        $event->listen('backend.menu.extendItems', function ($manager) {
            $manager->addSideMenuItem(
                'Initbiz.CumulusCore',
                'cumulus-main-menu',
                'cumulus-side-menu-subscriptions',
                [
                    'label'       => 'initbiz.cumulussubscriptions::lang.menu.subscriptions',
                    'icon'        => 'icon-clock-o',
                    'url'         => Backend::url('initbiz/cumulussubscriptions/subscriptions'),
                ]
            );

            $manager->addSideMenuItem(
                'Initbiz.CumulusCore',
                'cumulus-main-menu',
                'cumulus-side-menu-orders',
                [
                    'label'       => 'initbiz.cumulussubscriptions::lang.menu.orders',
                    'icon'        => 'icon-ticket',
                    'url'         => Backend::url('initbiz/cumulussubscriptions/orders'),
                    'permissions' => [
                        'initbiz.cumulussubscriptions.access_orders'
                    ]
                ]
            );
        });
    }
}
