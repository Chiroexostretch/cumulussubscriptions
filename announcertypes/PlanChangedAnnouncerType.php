<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\AnnouncerTypes;

use Validator;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusAnnouncements\Models\Announcement;
use Initbiz\CumulusSubscriptions\Models\Subscription;
use Initbiz\CumulusAnnouncements\Contracts\AnnouncerType;
use Initbiz\CumulusAnnouncements\Classes\AnnouncerTypeBase;

class PlanChangedAnnouncerType extends AnnouncerTypeBase implements AnnouncerType
{
    public $label = 'initbiz.cumulussubscriptions::lang.announcers.plan_changed';

    public function additionalFields()
    {
        return [
            'plans_from' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulussubscriptions::lang.announcers.plans_from',
            ],
            'plans_to' => [
                'type' => 'checkboxlist',
                'label' => 'initbiz.cumulussubscriptions::lang.announcers.plans_to',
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
            'plans_from' => 'required|array',
            'plans_to' => 'required|array',
        ];

        $validator = Validator::make($additionalData, $rules);
        if ($validator->fails()) {
            return;
        }

        Subscription::extend(function ($subscription) use ($announcer) {
            $subscription->bindEvent('model.beforeUpdate', function () use ($subscription, $announcer) {
                if (!$subscription->isDirty('plan_id')) {
                    return;
                }

                $additionalData = $announcer->additional_data;

                $planIdBeforeSave = $subscription->getOriginal('plan_id');
                if (!in_array($planIdBeforeSave, $additionalData['plans_from'], true)) {
                    return;
                }

                if (!in_array($subscription->plan_id, $additionalData['plans_to'], true)) {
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
        });
    }

    public function getPlansFromOptions()
    {
        return Plan::pluck('name', 'id');
    }

    public function getPlansToOptions()
    {
        return Plan::pluck('name', 'id');
    }
}
