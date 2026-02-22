<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AdjustOrdersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('initbiz_cumulussubscriptions_orders', 'invoice_id')) {
            Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
                $table->integer('plan_id')->unsigned()->nullable()->change();
                $table->integer('invoice_id')->unsigned()->nullable();
            });
        }

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->foreign('invoice_id', 'initbiz_cumulussubscriptions_orders_invoice_id')
                ->references('id')->on('responsiv_pay_invoices');
        });
    }

    public function down()
    {
        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->integer('plan_id')->unsigned()->nullable(false)->change();
        });

        Schema::table('initbiz_cumulussubscriptions_orders', function ($table) {
            $table->dropForeign('initbiz_cumulussubscriptions_orders_invoice_id');
        });
    }
}
