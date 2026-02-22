<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Models;

use Event;
use Model;
use Carbon\Carbon;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Initbiz\CumulusCore\Classes\Helpers;

/**
 * Subscription Model
 */
class Subscription extends Model
{
    use \October\Rain\Database\Traits\Nullable;
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string The database table used by the model.
     */
    public $table = 'initbiz_cumulussubscriptions_subscriptions';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['id'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [];

    /**
     * @var array Nullable attributes.
     */
    protected $nullable = [
        'plan_id_after_expiry',
        'ends_at'
    ];

    public $rules = [
        'cluster_id' => 'required',
        'plan' => 'required',
        'starts_at' => 'required',
        'ends_at' => 'required_if:is_expiring,1',
        'plan_after_expiry' => 'required_if:is_expiring,1',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
        'starts_at',
        'ends_at'
    ];

    /**
     * @var array Relations
     */
    public $belongsTo = [
        'cluster' => [
            Cluster::class,
            'table' => 'initbiz_cumuluscore_clusters'
        ],
        'plan' => [
            Plan::class,
            'table' => 'initbiz_cumuluscore_plans',
        ],
        'plan_after_expiry' => [
            Plan::class,
            'table' => 'initbiz_cumuluscore_plans',
            'key' => 'plan_id_after_expiry',
        ],
    ];

    public function filterFields($fields, $context = null)
    {
        if ($context !== "create") {
            $fields->cluster_id->readOnly = true;
            return;
        }

        if (empty($this->plan_id)) {
            $fields->ends_at->hidden = true;
            $fields->plan_after_expiry->hidden = true;
            $fields->is_expiring->hidden = true;
            return;
        } else {
            $fields->is_expiring->hidden = false;
            $fields->ends_at->hidden = false;
            $fields->plan_after_expiry->hidden = false;
        }

        $plan = Plan::find($this->plan_id);
        $isExpiring = $plan->is_expiring;

        $fields->is_expiring->value = $isExpiring;

        if ($isExpiring) {
            $fields->plan_after_expiry->value = $plan->plan_id_after_expiry;

            $addMethodName = 'add' . studly_case($plan->expiring_period);
            $expiringDate = Carbon::now()->$addMethodName($plan->expiring_count);

            $fields->ends_at->value = $expiringDate;
        } else {
            $fields->ends_at->value = "";
            $fields->plan_after_expiry->value = null;
        }
    }

    public function getClusterIdOptions()
    {
        // in preview return only single item
        if ($this->exists && $this->attributes['cluster_id']) {
            $cluster = Cluster::find($this->attributes['cluster_id']);
            return [$this->attributes['cluster_id'] => $cluster->name];
        }

        $clusters = Cluster::with('subscription')->get();

        // List only clusters that don't have subscription
        $options = [];
        foreach ($clusters as $cluster) {
            if (!$cluster->subscription) {
                $options[$cluster->id] = $cluster->name;
            }
        }

        return $options;
    }

    // Events

    public function beforeSave()
    {
        /**
         * Clean attributes depending on configuration
         */
        if (!$this->is_expiring) {
            (isset($this->ends_at)) ? $this->ends_at = null : null;
            (isset($this->plan_id_after_expiry)) ? $this->plan_id_after_expiry = null : null;
        }
    }

    public function afterSave()
    {
        $plan = $this->plan()->first();
        $cluster = $this->cluster()->first();
        $cluster->plan()->associate($plan);
        $cluster->save();
    }

    // Shortcut

    /**
     * The method is a shortcut to create new subscription for the cluster
     * based on config in the plan. Using the third parameter you can
     * override defaults set in plan.
     *
     * The method will not run if any subscription for the cluster already exists.
     *
     * @param  Cluster      $cluster        cluster
     * @param  Plan         $plan           plan
     * @param  array        $options        options to override
     * @return Subscription $subscription
     */
    public static function createShort(Cluster $cluster, Plan $plan, array $options = [])
    {
        $subscription = Subscription::where('cluster_id', $cluster->id)->first();

        if (!empty($subscription)) {
            return $subscription;
        }

        $subscription = new Subscription();
        $subscription->cluster_id = $cluster->id;
        $subscription->plan_id = $plan->id;
        $subscription->is_active = $options['is_active'] ?? true;
        $subscription->is_expiring = $options['is_expiring'] ?? $plan->is_expiring;
        $subscription->starts_at = $options['starts_at'] ?? Carbon::now();
        $subscription->created_at = Carbon::now();
        $subscription->updated_at = Carbon::now();
        $subscription->comment = $options['comment'] ?? "";

        if ($plan->is_expiring) {
            $addMethodName = 'add' . studly_case($plan->expiring_period);
            $expiringDate = Carbon::now()->$addMethodName($plan->expiring_count);

            $subscription->ends_at = $options['ends_at'] ?? $expiringDate;
            $subscription->plan_id_after_expiry = $options['plan_id_after_expiry'] ?? $plan->plan_id_after_expiry;
        }

        $subscription->save();

        return $subscription;
    }

    /**
     * Prolongs subscription till `$date` date.
     * @param  string $date        datestring in format dd-mm-yyyy
     * @return void
     */
    public function prolongTo(string $date)
    {
        $expiringDate = Carbon::createFromFormat('d-m-Y', $date);

        $this->is_expiring = true;
        $this->ends_at = $expiringDate;
        $this->starts_at = Carbon::now();

        if ($this->fireEvent('subscription.beforeProlong', true)) {
            return;
        }

        if (Event::fire('initbiz.cumulussubscriptions.beforeProlongSubscription', [$this], true)) {
            return;
        }

        $this->save();

        $this->fireEvent('subscription.prolong');
        Event::fire('initbiz.cumulussubscriptions.prolongSubscription', [$this]);
    }

    /**
     * Prolongs subscription for `$expiringCount` `$expiringPeriod`s
     * (for example prolong for 3 days, 2 weeks, 1 year and so on).
     * In other words if subscription was still active for 1 month then
     * running `$subscription->prolong(1,'months')` will make it active for two months.
     *
     * @param  int    $expiringCount    how many periods will be added to current ends_at date
     * @param  string $expiringPeriod   what periods will be added to current ends_at date
     *                                  (used in carbon: days, weeks, months, years...)
     * @return void
     */
    public function prolong(int $expiringCount, string $expiringPeriod)
    {
        $addMethodName = 'add' . studly_case($expiringPeriod);
        $endDate = $this->ends_at->format('d-m-Y');
        $expiringDate = Carbon::createFromFormat('d-m-Y', $endDate)->$addMethodName($expiringCount);

        $this->prolongTo($expiringDate->format('d-m-Y'));
    }

    /**
     * Prolongs the subscription using default plan period. In other words
     * if plan's default setting is to expire after one year, than the
     * subscription will prolong for one year.
     * @return void
     */
    public function prolongPlan()
    {
        $plan = $this->plan()->first();

        $this->prolong($plan->expiring_count, $plan->expiring_period);
    }

    /**
     * Overrides the current cluster's plan. If `$sumDates` is set to false,
     * the method will not add dates from current subscription ending and the
     * one specified and just starts from now.
     *
     * Instead of `setPlanAfterExpiry()` you may want to use `overrideCurrentPlan()`
     * which works similar, but changes the plan at time of running without waiting
     * for previous plan to expire. The method works in such a way that if previous
     * plan was expiring and new plan is expiring as well than those two dates will
     * sum up. It works well if our user still has for example 2 months of current
     * plan and we want to give him another 12.
     *
     * If you want to change the current plan without adding dates then you have
     * to set the third parameter to `false`.
     *
     * @param Plan $newPlan new plan to override old one
     * @param bool $sumDates if ends_at dates should be added, or start from now
     * @return void
     */
    public function overrideCurrentPlan(Plan $newPlan, bool $sumDates = true)
    {
        //If current subscription is expiring and the overriding is not, than set not expiring
        if ($newPlan->is_expiring) {
            $addMethodName = 'add' . studly_case($newPlan->expiring_period);

            if ($this->is_expiring && $newPlan->is_expiring) {
                //check if current subscription is_expiring and if overriding plan is_expiring, if yes, add these two dates
                $expiringDate = Carbon::now();
                if ($sumDates) {
                    $expiringDate = Carbon::create($this->ends_at);
                }
                $expiringDate = $expiringDate->$addMethodName($newPlan->expiring_count);
            } elseif (!$this->is_expiring && $newPlan->is_expiring) {
                //If current subscription is not expiring and the overriding is, than add it's periods to now
                $this->is_expiring = true;
                $expiringDate = Carbon::now()->$addMethodName($newPlan->expiring_count);
            }

            $this->plan_id_after_expiry = $newPlan->plan_id_after_expiry;
            $this->ends_at = $expiringDate;
        }

        $this->plan_id = $newPlan->id;
        $this->starts_at = Carbon::now();

        $this->save();
    }

    /**
     * Changes `plan_after_expiry` to the one `$plan`.
     * In other words, when the subscription expires the plan is
     * automatically changed to this plan.
     *
     * @param Plan $plan plan
     */
    public function setPlanAfterExpiry(Plan $plan)
    {
        $this->plan_id_after_expiry = $plan->id;

        $this->save();
    }

    /**
     * Function that returns true if the subscription ends in $days days or less
     *
     * @param integer $days
     * @return bool
     */
    public function endsIn($days): bool
    {
        if (!$this->is_expiring) {
            return false;
        }
        $expiringDate = Carbon::now()->addDays($days);
        $endsSoon = ($this->ends_at < $expiringDate) ? true : false;
        return $endsSoon;
    }

    /**
     * Return count of how many (by default) days left till end
     * it will return negative number if it ended in past
     * and null if the subscription is not expiring
     *
     * @param string $queryString
     * @return null|int
     */
    public function tillEnd($queryString = 'days'): ?int
    {
        if (!$this->is_expiring) {
            return null;
        }

        $now = Carbon::now();

        $diffMethodName = 'diffIn' . studly_case($queryString);
        $count = $this->ends_at->$diffMethodName($now);

        $count++;

        if ($now >= $this->ends_at) {
            $count = -1 * $count;
        }

        return $count;
    }

    // Scopes

    /**
     * Get only active subscriptions
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    /**
     * Get subscriptions that are expiring
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeExpiring($query)
    {
        return $query->where('is_expiring', 1);
    }

    /**
     * Get subscriptions that are not expiring
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeNotExpiring($query)
    {
        return $query->where('is_expiring', 0);
    }

    /**
     * Get subscriptions that have expired
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeExpired($query)
    {
        return $query->expiring()->where('ends_at', '<', Carbon::now());
    }

    /**
     * Get subscriptions that are ending in $days days
     *
     * @param QueryBuilder $query
     * @param int $days
     * @return QueryBuilder
     */
    public function scopeEndingIn($query, $days)
    {
        $now = Carbon::now();
        $expiringDate = Carbon::now()->addDays($days);
        return $query->expiring()->where('ends_at', '>=', $now)->where('ends_at', '<=', $expiringDate);
    }

    /**
     * Get subscriptions that are ending in exactly $days days
     *
     * @param QueryBuilder $query
     * @param int $days
     * @return QueryBuilder
     */
    public function scopeEndingInExactly($query, $days)
    {
        $expiringDate = Carbon::now()->addDays($days)->setTime(0, 0, 0);
        $expiringDateEnd = Carbon::now()->addDays($days)->setTime(23, 59, 59);
        return $query->expiring()->where('ends_at', '>=', $expiringDate)->where('ends_at', '<=', $expiringDateEnd);
    }

    /**
     * Get subscriptions that were created exactly $days days ago
     *
     * @param QueryBuilder $query
     * @param int $days
     * @return QueryBuilder
     */
    public function scopeStartedExactlyDaysAgo($query, $days)
    {
        $startedDate = Carbon::now()->subDays($days)->setTime(0, 0, 0);
        $startedDateEnd = Carbon::now()->subDays($days)->setTime(23, 59, 59);
        return $query->where('starts_at', '>=', $startedDate)->where('starts_at', '<=', $startedDateEnd);
    }

    // Scopes for filtering subscriptions in backend

    public function scopeApplyPlanFilter($query, $filtered)
    {
        return $query->whereHas('plan', function ($q) use ($filtered) {
            $q->whereIn('id', $filtered);
        });
    }

    public function scopeApplyPlanAfterExpiryFilter($query, $filtered)
    {
        return $query->expiring()->whereHas('plan_after_expiry', function ($q) use ($filtered) {
            $q->whereIn('id', $filtered);
        });
    }

    // Permissions

    public function canApply()
    {
        //TODO: Add permission
        return true;
    }

    // Helpers

    /**
     * Get subscription of cluster using clusterSlug
     * If you are sure the user is logged in you can omit the parameter
     * then the function will use current cluster
     *
     * @param string $clusterSlug
     * @return Subscription
     */
    public static function forCluster($clusterSlug = "")
    {
        if (empty($clusterSlug)) {
            $cluster = Helpers::getCluster();
            $clusterSlug = $cluster->slug;
        }
        return Subscription::where('cluster_slug', $clusterSlug)->first();
    }
}
