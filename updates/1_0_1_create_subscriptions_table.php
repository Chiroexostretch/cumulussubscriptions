<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class CreateSubscriptionsTable extends Migration
{
    public function up()
    {
        Schema::create('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->boolean('is_active');
            $table->string('cluster_slug')->nullable();
            $table->integer('cluster_id')->unsigned()->nullable();
            $table->integer('plan_id')->unsigned()->nullable();
            $table->boolean('is_expiring')->default(false)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->text('comment')->nullable();
            $table->integer('plan_id_after_expiry')->unsigned()->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->foreign('plan_id', 'initbiz_plan_id_subscription_foreign')->references('id')->on('initbiz_cumuluscore_plans')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('initbiz_cumulussubscriptions_subscriptions');
    }
}
