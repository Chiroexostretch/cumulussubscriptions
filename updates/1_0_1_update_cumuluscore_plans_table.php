<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class UpdateCumuluscorePlansTable extends Migration
{
    public function up()
    {
        Schema::table('initbiz_cumuluscore_plans', function ($table) {
            $table->boolean('is_expiring')->nullable();
            $table->integer('plan_id_after_expiry')->unsigned()->nullable();
            $table->integer('expiring_count')->unsigned()->nullable();
            $table->string('expiring_period')->nullable();
            $table->boolean('is_paid')->nullable();
            $table->integer('amount')->unsigned()->nullable();
            $table->integer('currency_id')->unsigned()->nullable();
        });
    }

    public function down()
    {
        $columns = [
            'is_expiring',
            'plan_id_after_expiry',
            'expiring_count',
            'expiring_period',
            'is_paid',
            'amount',
            'currency_id',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('initbiz_cumuluscore_plans', $column)) {
                Schema::table('initbiz_cumuluscore_plans', function ($table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
}
