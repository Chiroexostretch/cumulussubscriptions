<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AddMissingForeignKeysAndIndexes extends Migration
{
    public function up()
    {
        Schema::table('initbiz_cumuluscore_plans', function ($table) {
            $table->foreign('plan_id_after_expiry', 'initbiz_cumulussubscriptions_plans_plan_id_after_expiry')
                ->references('id')->on('initbiz_cumuluscore_plans');
        });

        Schema::table('initbiz_cumuluscore_plans', function ($table) {
            $table->foreign('currency_id', 'initbiz_cumulussubscriptions_plans_currency_id')
                ->references('id')->on('responsiv_currency_currencies');
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->foreign('plan_id_after_expiry', 'initbiz_cumulussubscriptions_subscriptions_plan_id_after_expiry')
                ->references('id')->on('initbiz_cumuluscore_plans');
        });

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->foreign('currency_id', 'initbiz_cumulussubscriptions_orders_currency_id')
                ->references('id')->on('responsiv_currency_currencies');
        });

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->foreign('cluster_id', 'initbiz_cumulussubscriptions_orders_cluster_id')
                ->references('id')->on('initbiz_cumuluscore_clusters');
        });

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->foreign('plan_id', 'initbiz_cumulussubscriptions_orders_plan_id')
                ->references('id')->on('initbiz_cumuluscore_plans');
        });
    }

    public function down()
    {
        Schema::table('initbiz_cumuluscore_plans', function ($table) {
            $table->dropForeign('initbiz_cumulussubscriptions_plans_plan_id_after_expiry');
            $table->dropForeign('initbiz_cumulussubscriptions_plans_currency_id');
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->dropForeign('initbiz_cumulussubscriptions_subscriptions_plan_id_after_expiry');
        });

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->dropForeign('initbiz_cumulussubscriptions_orders_currency_id');
            $table->dropForeign('initbiz_cumulussubscriptions_orders_cluster_id');
            $table->dropForeign('initbiz_cumulussubscriptions_orders_plan_id');
        });
    }
}
