<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Tests\Classes;

use Storage;
use Responsiv\Currency\Models\Currency;
use Initbiz\InitDry\Tests\Classes\FullPluginTestCase;

class SubscriptionsTestCase extends FullPluginTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $currency = new Currency();
        $currency->is_enabled = true;
        $currency->name = 'Polski złoty';
        $currency->currency_code = 'PLN';
        $currency->currency_symbol = 'zł';
        $currency->decimal_point = ',';
        $currency->thousand_separator = '';
        $currency->place_symbol_before = false;
        $currency->initbiz_money_fraction_digits = 2;
        $currency->save();
    }
}
