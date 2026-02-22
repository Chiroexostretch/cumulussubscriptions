<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\EventHandlers;

use Initbiz\CumulusSubscriptions\Models\Subscription;

class CumulusHandler
{
    public function subscribe($event)
    {
        $this->createSubscriptionsAutomatically($event);
    }

    protected function createSubscriptionsAutomatically($event)
    {
        $event->listen('initbiz.cumuluscore.autoAssignClusterToPlan', function ($cluster, $plan) {
            Subscription::createShort($cluster, $plan);
        });
    }
}
