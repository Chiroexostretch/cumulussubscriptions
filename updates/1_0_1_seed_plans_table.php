<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Initbiz\CumulusCore\Models\Plan;
use October\Rain\Database\Updates\Seeder;

class SeedPlansTable extends Seeder
{
    public function run()
    {
        $plans = Plan::all();
        foreach ($plans as $plan) {
            $plan->is_expiring = false;
            $plan->is_paid = false;
            $plan->save();
        }
    }
}
