<?php

namespace Botble\CarManager\Forms\Settings;

use Botble\Base\Facades\Assets;
use Botble\Base\Forms\FieldOptions\AlertFieldOption;
use Botble\Base\Forms\Fields\AlertField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\CarManager\Http\Requests\Settings\CurrencySettingRequest;
use Botble\CarManager\Models\Currency;
use Botble\Setting\Forms\SettingForm;

class CurrencySettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        Assets::addScripts(['jquery-ui'])
            ->addScriptsDirectly('vendor/core/plugins/car-manager/js/currencies.js')
            ->addStylesDirectly('vendor/core/plugins/car-manager/css/currencies.css');

        $currencies = Currency::query()
            ->oldest('order')
            ->get();

        $this
            ->setSectionTitle(trans('plugins/car-manager::currency.currencies'))
            ->setSectionDescription(trans('plugins/car-manager::currency.setting_description'))
            ->setFormOptions([
                'class' => 'currency-setting-form',
            ])
            ->contentOnly()
            ->setValidatorClass(CurrencySettingRequest::class)
            ->add('enable_auto_detect_visitor_currency', OnOffCheckboxField::class, [
                'label' => trans('plugins/car-manager::currency.enable_auto_detect_visitor_currency'),
                'value' => get_car_manager_setting('enable_auto_detect_visitor_currency', false),
                'help_block' => [
                    'text' => trans(
                        'plugins/car-manager::currency.auto_detect_visitor_currency_description'
                    ),
                ],
            ])
            ->add('add_space_between_price_and_currency', OnOffCheckboxField::class, [
                'label' => trans('plugins/car-manager::currency.add_space_between_price_and_currency'),
                'value' => get_car_manager_setting('add_space_between_price_and_currency', false),
                'help_block' => [
                    'text' => trans('plugins/car-manager::currency.add_space_between_price_and_currency_helper'),
                ],
            ])
            ->add('thousands_separator', SelectField::class, [
                'label' => trans('plugins/car-manager::currency.thousands_separator'),
                'selected' => get_car_manager_setting('thousands_separator', ','),
                'choices' => [
                    ',' => trans('plugins/car-manager::currency.separator_comma'),
                    '.' => trans('plugins/car-manager::currency.separator_period'),
                    'space' => trans('plugins/car-manager::currency.separator_space'),
                ],
                'help_block' => [
                    'text' => trans('plugins/car-manager::currency.thousands_separator_helper'),
                ],
            ])
            ->add('decimal_separator', SelectField::class, [
                'label' => trans('plugins/car-manager::currency.decimal_separator'),
                'selected' => get_car_manager_setting('decimal_separator', '.'),
                'choices' => [
                    ',' => trans('plugins/car-manager::currency.separator_comma'),
                    '.' => trans('plugins/car-manager::currency.separator_period'),
                    'space' => trans('plugins/car-manager::currency.separator_space'),
                ],
                'help_block' => [
                    'text' => trans('plugins/car-manager::currency.decimal_separator_helper'),
                ],
            ])
            ->add('api_provider_field', HtmlField::class, [
                'html' => view('plugins/car-manager::settings.partials.currencies.api-provider-fields'),
            ])
            ->add('use_exchange_rate_from_api', 'onOffCheckbox', [
                'label' => trans('plugins/car-manager::currency.use_exchange_rate_from_api'),
                'value' => get_car_manager_setting('use_exchange_rate_from_api', false),
                'help_block' => [
                    'text' => trans('plugins/car-manager::currency.use_exchange_rate_from_api_helper'),
                ],
            ])
            ->add('data_currencies', HtmlField::class, [
                'html' => view(
                    'plugins/car-manager::settings.partials.currencies.data-currency-fields',
                    compact('currencies')
                ),
            ])
            ->add('currency_table', HtmlField::class, [
                'html' => view('plugins/car-manager::settings.partials.currencies.currency-table'),
            ])
            ->add(
                'default_currency_warning',
                AlertField::class,
                AlertFieldOption::make()->type('warning')->content(
                    trans('plugins/car-manager::currency.default_currency_warning')
                )
            );
    }
}
