<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\AnnouncerTypes;

use Event;
use Validator;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class PlanProlongAnnouncerType extends AnnouncerTypeBase implements AnnouncerType
{
    public $label = 'initbiz.cumulussubscriptions::lang.announcers.plan_prolong';

    public function additionalFields()
    {
        return [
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
            'plans' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Event::listen('initbiz.cumulussubscriptions.prolongSubscription', function ($subscription) use ($announcer) {
            $plan = $subscription->plan;
            $additionalData = $announcer->additional_data;

            if (!in_array($plan->id, $additionalData['plans'], true)) {
                return;
            }

            $cluster = $subscription->cluster;
            $cluster->loadMissing(['subscription', 'plan']);

            $announcement = Announcement::ofAnnouncer($announcer);
            $announcement->receiver = 'clusters';

            $deferredBindingKey = \Str::password(32, true, false, false);
            $announcement->clusters()->add($cluster, $deferredBindingKey);
            $announcement->save(null, $deferredBindingKey);
        });
    }

    public function getPlansOptions()
    {
        return Plan::all()->pluck('name', 'id');
    }
}
