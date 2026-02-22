<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\AnnouncerTypes;

use Event;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class PaymentFailedAnnouncerType extends AnnouncerTypeBase implements AnnouncerType
{
    public $label = 'initbiz.cumulussubscriptions::lang.announcers.payment_failed';
    public $icon = 'icon-money';

    public function handle($announcer)
    {
        Event::listen('initbiz.cumulussubscriptions.paymentFailed', function ($cluster) use ($announcer) {
            $cluster->loadMissing(['subscription', 'plan']);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters';

            $deferredBindingKey = \Str::password(32, true, false, false);
            $announcement->clusters()->add($cluster, $deferredBindingKey);
            $announcement->save(null, $deferredBindingKey);
        });
    }
}
