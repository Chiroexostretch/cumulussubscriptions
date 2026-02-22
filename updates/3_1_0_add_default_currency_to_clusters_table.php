<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AddDefaultCurrencyToClustersTable extends Migration
{
    public function up()
    {
        Schema::table('initbiz_cumuluscore_clusters', function ($table) {
            $table->string('default_currency')->nullable();
        });
    }

    public function down()
    {
        if (Schema::hasColumn('initbiz_cumuluscore_clusters', 'default_currency')) {
            Schema::table('initbiz_cumuluscore_clusters', function ($table) {
                $table->dropColumn('default_currency');
            });
        }
    }
}
