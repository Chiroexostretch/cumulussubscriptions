<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AddClusterToResponsivPayInvoicesTable extends Migration
{
    public function up()
    {
        Schema::table('responsiv_pay_invoices', function ($table) {
            $table->integer('ic_cluster_id')->unsigned()->nullable();
        });

        Schema::table('responsiv_pay_invoices', function ($table) {
            $table->foreign('ic_cluster_id', 'responsiv_pay_invoices_ic_cluster_id')
                ->references('id')->on('initbiz_cumuluscore_clusters');
        });
    }

    public function down()
    {
        Schema::table('responsiv_pay_invoices', function ($table) {
            $table->dropForeign('responsiv_pay_invoices_ic_cluster_id');
        });

        Schema::table('responsiv_pay_invoices', function ($table) {
            $table->dropColumn('ic_cluster_id');
        });
    }
}
