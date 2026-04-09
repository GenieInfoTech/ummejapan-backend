<?php

namespace Botble\CarManager\Facades;

use Botble\CarManager\Supports\CurrencySupport;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void setApplicationCurrency(\Botble\CarManager\Models\Currency $currency)
 * @method static \Botble\CarManager\Models\Currency|null getApplicationCurrency()
 * @method static \Botble\CarManager\Models\Currency|null getDefaultCurrency()
 * @method static \Illuminate\Support\Collection currencies()
 * @method static string|null detectedCurrencyCode()
 * @method static array countryCurrencies()
 * @method static array currencyCodes()
 * @method static \Botble\CarManager\Models\Currency setCurrencyExchangeRate(\Botble\CarManager\Models\Currency $currency)
 * @method static \Botble\CarManager\Services\ExchangeRates\ExchangeRateInterface getExchangeRateService()
 * @method static float convertFromDefaultCurrency(float $amount, \Botble\CarManager\Models\Currency $currency)
 * @method static float convertToDefaultCurrency(float $amount, \Botble\CarManager\Models\Currency $currency)
 * @method static string formatPrice(float $amount, ?\Botble\CarManager\Models\Currency $currency = null, bool $withCurrencySymbol = true, bool $useDefaultCurrency = false)
 *
 * @see \Botble\CarManager\Supports\CurrencySupport
 */
class Currency extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CurrencySupport::class;
    }
}
