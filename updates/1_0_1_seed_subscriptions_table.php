<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Initbiz\CumulusCore\Models\Cluster;
use October\Rain\Database\Updates\Seeder;
use Initbiz\CumulusSubscriptions\Models\Subscription;

class SeedSubscriptionsTable extends Seeder
{
    public function run()
    {
        $clusters = Cluster::all();
        foreach ($clusters as $cluster) {
            $plan = $cluster->plan()->first();
            if ($plan) {
                Subscription::createShort($cluster, $plan);
            }
        }
    }
}
