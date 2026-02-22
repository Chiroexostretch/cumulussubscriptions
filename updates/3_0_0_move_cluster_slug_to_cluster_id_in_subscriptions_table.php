<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Updates;

use Schema;
use Initbiz\CumulusCore\Models\Cluster;
use October\Rain\Database\Updates\Migration;
use Initbiz\CumulusSubscriptions\Models\Subscription;

class MoveClusterSlugToClusterIdInSubscriptionsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('initbiz_cumulussubscriptions_subscriptions', 'cluster_id')) {
            Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
                $table->integer('cluster_id')->unsigned()->nullable();
            });
        }

        foreach (Subscription::all() as $subscription) {
            if (!empty($subscription->cluster_slug)) {
                $cluster = Cluster::where('slug', $subscription->cluster_slug)->first();
                $subscription->cluster_id = $cluster->id;
                $subscription->save();
            }
        }

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->integer('cluster_id')->unsigned()->nullable(false)->change();
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->dropColumn('cluster_slug');
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->foreign('cluster_id', 'initbiz_cumulussubscriptions_subscriptions_cluster_id')
                ->references('id')->on('initbiz_cumuluscore_clusters');
        });
    }

    public function down()
    {
        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->dropForeign('initbiz_cumulussubscriptions_subscriptions_cluster_id');
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->string('cluster_slug')->nullable();
        });

        foreach (Subscription::all() as $subscription) {
            $cluster = Cluster::find($subscription->cluster_id);
            $subscription->cluster_slug = $cluster->slug;
            $subscription->save();
        }

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->string('cluster_slug')->nullable(false)->change();
        });

        Schema::table('initbiz_cumulussubscriptions_subscriptions', function ($table) {
            $table->dropColumn('cluster_id');
        });
    }
}
