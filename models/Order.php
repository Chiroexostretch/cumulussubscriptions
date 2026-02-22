<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Models;

use Db;
use Event;
use Model;
use Carbon\Carbon;
use Responsiv\Pay\Models\Invoice;
use Initbiz\CumulusCore\Models\Plan;
use Initbiz\CumulusCore\Models\Cluster;
use Responsiv\Currency\Models\Currency;
use Initbiz\CumulusCore\Classes\Helpers;
use Initbiz\Money\Classes\Helpers as MoneyHelpers;
use Initbiz\InitDry\Classes\PluginRegistrationManager;
use Initbiz\CumulusSubscriptions\OrderTypes\OrderTypeBase;

/**
 * Order Model
 */
class Order extends Model
{
    use \October\Rain\Database\Traits\Nullable;
    use \Initbiz\CumulusCore\Traits\ClusterFiltrable;

    /**
     * @var string The database table used by the model.
     */
    public $table = 'initbiz_cumulussubscriptions_orders';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [];

    protected $jsonable = [
        'transaction_data',
        'additional_data'
    ];

    protected $nullable = [
        'days',
        'paid_at',
        'comment',
        'transaction_data',
        'additional_data'
    ];

    public $implement = ['Initbiz.Money.Behaviors.MoneyFields'];

    protected $dates = [
        'created_at',
        'updated_at',
        'paid_at',
    ];

    protected $appends = [
        'price',
    ];

    public $moneyFields = [
        'price' => [
            'amountColumn' => 'amount',
            'currencyIdColumn' => 'currency_id'
        ]
    ];

    public $belongsTo = [
        'cluster' => [
            Cluster::class,
            'table' => 'initbiz_cumuluscore_clusters',
            'key' => 'cluster_id',
        ],
        'plan' => [
            Plan::class,
            'table' => 'initbiz_cumuluscore_clusters',
            'key' => 'plan_id',
        ],
        'invoice' => [
            Invoice::class,
            'table' => 'responsiv_pay_invoices',
        ],
        'currency' => [
            Currency::class,
            'table' => 'responsiv_currency_currencies',
        ],
    ];

    // Local cache to reduce requests to DB
    private $orderTypesDefs;

    public function getPlanIdOptions()
    {
        if (empty($this->cluster)) {
            return [];
        }

        if (empty($this->type)) {
            return [];
        }

        $options = [];
        $orderType = $this->getOrderType();
        $plans = $orderType->getRelatedPlans();
        if (!$plans->isEmpty()) {
            $options = $plans->pluck('name', 'id')->toArray();
        }
        return $options;
    }

    public function getAllTypesOptions()
    {
        $options = [];
        $orderTypes = $this->getRegisteredOrderTypes();
        foreach ($orderTypes as $orderTypeCode => $orderTypeClass) {
            $orderTypeInstance = new $orderTypeClass($this);
            $options[$orderTypeCode] = $orderTypeInstance->getLabel();
        }

        return $options;
    }

    public function getTypeOptions()
    {
        $options = [];
        if ($this->cluster) {
            $orderTypes = $this->getOrderTypes();
            foreach ($orderTypes as $orderTypeCode => $orderTypeInstance) {
                $options[$orderTypeCode] = $orderTypeInstance->getLabel();
            }
        }

        return $options;
    }

    public function getDaysAttribute()
    {
        if ($this->exists && isset($this->attributes['days'])) {
            return $this->attributes['days'];
        }

        if (!empty($this->cluster)) {
            $subscription = $this->cluster->subscription()->first();
            $days = $subscription->tillEnd();
            return $days;
        }

        return '';
    }

    public function filterFields($fields, $context = null)
    {
        if ($context === 'update') {
            $fields->cluster->readOnly = true;
            $fields->plan_id->readOnly = true;
            $fields->type->readOnly = true;
            if ($this->is_paid) {
                $fields->price->readOnly = true;
            }
        }

        if (empty($this->cluster)) {
            return;
        }

        // Types dropdown

        $applicableTypes = $this->getOrderTypes();
        if (count($applicableTypes) === 1) {
            $type = array_keys($applicableTypes)[0];
            $this->type = $fields->type->value = $type;
        }

        if (empty($this->type)) {
            return;
        }

        // Plan ID dropdown

        $orderType = $this->getOrderType();
        $relatedPlans = $orderType->getRelatedPlans();
        if (!$relatedPlans || $relatedPlans->isEmpty()) {
            $fields->plan_id->options = [
                "" => "initbiz.cumulussubscriptions::lang.order_form.no_plans_in_path",
            ];
            $fields->plan_id->disabled = true;
        }

        if ($defaultPlan = $orderType->getDefaultPlan()) {
            $fields->plan_id->value = $defaultPlan->id;
        }

        if ($relatedPlans->count() === 1) {
            $fields->plan_id->value = $relatedPlans->first()->id;
        }

        // Price

        if (empty($fields->price->value['amount'] ?? '')) {
            $fields->price->value = $this->calculateTotalPrice();
        }
    }

    public function scopeApplyTypesFilter($query, $selectedTypes)
    {
        return $query->whereIn('type', $selectedTypes);
    }

    public function scopeApplyIsPaidFilter($query, $filterValue)
    {
        // 0 for off, 1 for indeterminate and 2 for on for default value
        if ($filterValue === "0") {
            return $query;
        } elseif ($filterValue === "1") {
            return $query->where('paid_at', null);
        } elseif ($filterValue === "2") {
            return $query->where('paid_at', '!=', null);
        }
    }

    public function scopeApplyClusterFilter($query, $filtered)
    {
        return $query->whereHas('cluster', function ($q) use ($filtered) {
            $q->whereIn('initbiz_cumuluscore_clusters.id', $filtered);
        });
    }

    public function getIsPaidAttribute()
    {
        return (empty($this->paid_at)) ? false : true;
    }

    public function getDescriptionAttribute()
    {
        $orderType = $this->getOrderType();
        return $orderType->getOrderDescription();
    }

    public function beforeCreate()
    {
        Event::fire('initbiz.cumulussubscriptions.beforeOrderCreate', $this);
        $orderType = $this->getOrderType();

        $additionalData = $this->additional_data ?? [];
        $this->additional_data = $additionalData + $orderType->getAdditionalData();
    }

    public function afterCreate()
    {
        $cluster = $this->cluster;
        if (empty($cluster)) {
            $cluster = Helpers::getCluster();
        }

        Db::transaction(function () use ($cluster) {
            /**
             * For makeInvoice see:
             * @see \Initbiz\CumulusSubscriptions\EventHandlers\ClusterHandler
             */
            $invoice = $cluster->makeInvoice();
            $invoice->save();

            $orderType = $this->getOrderType();
            $items = $orderType->makeInvoiceItems();
            foreach ($items as $item) {
                $item->invoice_id = $invoice->id;
                $item->save();
            }
            $invoice->calculateTotals($items);
            $invoice->save();

            $this->invoice_id = $invoice->id;
            $this->save();
        });
    }

    /**
     * Mark the order as paid
     *
     * @return void
     */
    public function markAsPaid()
    {
        Db::transaction(function () {
            Event::fire('initbiz.cumulussubscriptions.beforeMarkAsPaid', [$this]);
            $this->paid_at = Carbon::now();
            $this->save();
            $this->invoice->markAsPaymentProcessed();
        });
    }

    /**
     * Apply the order - it should usually be done at the time of marking the order as paid
     *
     * @return void
     */
    public function apply()
    {
        // You can use the event to prevent this function to continue
        // if you want to perform your own logic
        $state = Event::fire('initbiz.cumulussubscriptions.beforeOrderApply', [&$this], true);

        if ($state === false) {
            return false;
        }

        $orderType = $this->getOrderType();
        $orderType->apply();
    }

    // Permissions

    public function canMarkAsPaid()
    {
        //TODO: add permission
        return !$this->is_paid;
    }

    public function canApply()
    {
        //TODO: add permission
        return true;
    }

    // Constructors

    public static function fromArray(array $data): Order
    {
        $attributes = [
            'additional_data', 'amount', 'cluster_id', 'comment',
            'created_at', 'currency_id', 'days', 'paid_at', 'plan_id',
            'status', 'transaction_data', 'type', 'price',
        ];

        $order = new Order();

        foreach ($attributes as $attribute) {
            if (isset($data[$attribute])) {
                $order->$attribute = $data[$attribute];
            }
        }

        return $order;
    }

    public function calculateTotalPrice()
    {
        $orderType = $this->getOrderType();
        $invoice = $this->cluster->makeInvoice();
        $items = $orderType->makeInvoiceItems();
        $invoice->calculateTotals($items);

        $tmpPrice = $orderType->calculatePrice();
        $tmpPrice['amount'] = MoneyHelpers::intFromFloat($invoice->total, $this->price['currency']);
        $this->price = $tmpPrice;
    }

    // Order types

    public function getOrderType(): ?OrderTypeBase
    {
        $orderTypesDefs = $this->getRegisteredOrderTypes();

        foreach ($orderTypesDefs as $orderTypeCode => $orderTypeClass) {
            if ($orderTypeCode === $this->type) {
                return new $orderTypeClass($this);
            }
        }

        return null;
    }

    public function getOrderTypes()
    {
        $orderTypesDefs = $this->getRegisteredOrderTypes();

        $orderTypes = [];
        foreach ($orderTypesDefs as $orderTypeCode => $orderTypeClass) {
            $orderType = new $orderTypeClass($this);
            if ($orderType->isApplicable()) {
                $orderTypes[$orderTypeCode] = $orderType;
            }
        }

        return $orderTypes;
    }

    public function getRegisteredOrderTypes()
    {
        if ($this->orderTypesDefs) {
            return $this->orderTypesDefs;
        }

        $registrationManager = PluginRegistrationManager::instance();
        $orderTypesDefs = $registrationManager->runMethod('registerCumulusOrderTypes');

        Event::fire('initbiz.cumulussubscriptions.extendOrderTypes', [&$orderTypesDefs]);

        return $this->orderTypesDefs = $orderTypesDefs;
    }
}
