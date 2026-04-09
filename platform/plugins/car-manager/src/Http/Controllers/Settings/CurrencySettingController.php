<?php

namespace Botble\CarManager\Http\Controllers\Settings;

use Botble\CarManager\Facades\Currency;
use Botble\CarManager\Forms\Settings\CurrencySettingForm;
use Botble\CarManager\Http\Requests\Settings\CurrencySettingRequest;
use Botble\CarManager\Services\StoreCurrenciesService;
use Illuminate\Support\Facades\Cache;

class CurrencySettingController extends SettingController
{
    public function edit()
    {
        $this->pageTitle(trans('plugins/car-manager::currency.currencies'));

        $form = CurrencySettingForm::create();

        return view('plugins/car-manager::settings.currency', compact('form'));
    }

    public function update(CurrencySettingRequest $request, StoreCurrenciesService $service)
    {
        $this->saveSettings($request->except([
            'currencies',
            'currencies_data',
            'deleted_currencies',
        ]));

        $currencies = json_decode($request->validated('currencies'), true) ?: [];

        if (! $currencies) {
            return $this
                ->httpResponse()
                ->setNextUrl(route('car-manager.settings.currencies'))
                ->setError()
                ->setMessage(trans('plugins/car-manager::currency.require_at_least_one_currency'));
        }

        $deletedCurrencies = json_decode($request->input('deleted_currencies', []), true) ?: [];

        $service->execute($currencies, $deletedCurrencies);

        return $this
            ->httpResponse()
            ->setMessage(trans('core/base::notices.update_success_message'));
    }

    public function updateCurrenciesFromExchangeApi()
    {
        try {
            $service = app(Currency::class)->getExchangeRateService();
            $service->getCurrentExchangeRate();

            return $this
                ->httpResponse()
                ->setMessage(trans('plugins/car-manager::currency.update_currency_rates_success'));
        } catch (\Exception $e) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($e->getMessage());
        }
    }

    public function clearCacheCurrencyRates()
    {
        Cache::forget('car_manager_currency_exchange_rate');

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::currency.clear_cache_rates_success'));
    }
}
