<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('initbiz_cumulussubscriptions_orders', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('type');
            $table->integer('amount')->unsigned();
            $table->integer('currency_id')->unsigned();
            $table->dateTime('paid_at')->nullable();
            $table->integer('cluster_id')->unsigned();
            $table->integer('plan_id')->unsigned();
            $table->integer('days')->nullable();
            $table->string('status')->default('draft');
            $table->mediumText('comment')->nullable();
            $table->mediumText('transaction_data')->nullable();
            $table->mediumText('additional_data')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('initbiz_cumulussubscriptions_orders');
    }
}
