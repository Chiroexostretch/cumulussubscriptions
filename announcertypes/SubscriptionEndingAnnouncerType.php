<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\AnnouncerTypes;

use Event;
use Validator;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class SubscriptionEndingAnnouncerType extends AnnouncerTypeBase implements AnnouncerType
{
    public $label = 'initbiz.cumulussubscriptions::lang.announcers.subscription_ending';
    public $icon = 'icon-calendar-disable';

    public function additionalFields()
    {
        return [
            'ending_in' => [
                'type' => 'number',
                'label' => 'initbiz.cumulussubscriptions::lang.announcers.ending_in',
                'default' => 14,
            ],
            'plans' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulussubscriptions::lang.announcers.plans',
            ],
        ];
    }

    public function handle($announcer)
    {
        $additionalData = $announcer->additional_data;

        if (empty($additionalData)) {
            return;
        }

        $rules = [
            'ending_in' => 'required|int',
            'plans' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.findExpiringSubscriptions', function () use ($announcer) {
            $additionalData = $announcer->additional_data;

            $expiringSubscriptions = Subscription::with(['cluster.plan'])
                ->active()
                ->endingInExactly($additionalData['ending_in'])
                ->get();

            if ($expiringSubscriptions->isEmpty()) {
                return;
            }

            $deferredBindingKey = \Str::password(32, true, false, false);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters';

            foreach ($expiringSubscriptions as $subscription) {
                $cluster = $subscription->cluster;
                $cluster->setRelation('subscription', $subscription);
                if (in_array($cluster->plan->id, $additionalData['plans'], true)) {
                    $announcement->plans()->add($cluster->plan, $deferredBindingKey);
                }
            }

            if (empty($announcement->clusters)) {
                return;
            }

            $announcement->save(null, $deferredBindingKey);
        });
    }

    public function getPlansOptions()
    {
        return Plan::all()->pluck('name', 'id');
    }
}
