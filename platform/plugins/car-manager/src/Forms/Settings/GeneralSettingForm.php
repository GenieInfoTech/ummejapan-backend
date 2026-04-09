<?php

namespace Botble\CarManager\Forms\Settings;

use Botble\Base\Facades\Assets;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Enums\CommissionFeeTypeEnum;
use Botble\CarManager\Enums\DistanceUnitEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\Settings\GeneralSettingRequest;
use Botble\CarManager\Models\CarCategory;
use Botble\Setting\Forms\SettingForm;

class GeneralSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        Assets::addStylesDirectly('vendor/core/core/base/libraries/tagify/tagify.css')
            ->addScriptsDirectly([
                'vendor/core/core/base/libraries/tagify/tagify.js',
                'vendor/core/core/base/js/tags.js',
                'vendor/core/plugins/car-manager/js/commission-setting.js',
            ]);

        $commissionEachCategory = [];

        if (CarManagerHelper::isCommissionCategoryFeeBasedEnabled()) {
            $commissionEachCategory = CarCategory::getCommissionEachCategory();
        }

        $this
            ->setSectionTitle(trans('plugins/car-manager::settings.general.title'))
            ->setSectionDescription(trans('plugins/car-manager::settings.general.description'))
            ->setFormOptions([
                'class' => 'main-setting-form',
            ])
            ->setValidatorClass(GeneralSettingRequest::class)
            ->add(
                'enabled_multi_vendor',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value($enabledMultiVendor = get_car_manager_setting('enabled_multi_vendor', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.enabled_multi_vendor'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enabled_multi_vendor_helper'))
            )
            ->addOpenCollapsible('enabled_multi_vendor', '1', $enabledMultiVendor == 1)
            ->add(
                'enable_post_approval',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.general.forms.enabled_post_approval'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enabled_post_approval_helper'))
                    ->value(setting('enable_post_approval', true))
            )
            ->add(
                'commission_settings_title',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<h4>' . trans('plugins/car-manager::settings.commission.title') . '</h4>')
                    ->colspan(2)
            )
            ->add(
                'commission_settings_description',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<p class="text-muted">' . trans('plugins/car-manager::settings.commission.description') . '</p>')
                    ->colspan(2)
            )
            ->add(
                'rental_commission_fee',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.commission.default_commission_fee'))
                    ->placeholder(trans('plugins/car-manager::settings.commission.default_commission_fee_placeholder'))
                    ->value(CarManagerHelper::getSetting('rental_commission_fee', 0))
                    ->min(0)
                    ->max(100)
            )
            ->add(
                'commission_fee_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.commission.commission_fee_type'))
                    ->choices(CommissionFeeTypeEnum::labels())
                    ->selected(CarManagerHelper::getSetting('commission_fee_type', CommissionFeeTypeEnum::PERCENTAGE))
            )
            ->add(
                'enable_commission_fee_for_each_category',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.commission.enable_commission_fee_for_each_category'))
                    ->value(CarManagerHelper::isCommissionCategoryFeeBasedEnabled())
                    ->attributes([
                        'data-bb-toggle' => 'collapse',
                        'data-bb-target' => '.category-commission-fee-settings',
                    ])
            )
            ->add('category_commission_fee_fields', 'html', [
                'html' => view(
                    'plugins/car-manager::settings.partials.category-commission-fee-fields',
                    compact('commissionEachCategory')
                )->render(),
            ])
            ->addCloseCollapsible('enabled_multi_vendor', '1')
            ->add(
                'enabled_car_rental',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('enabled_car_rental', true))
                    ->label(trans('plugins/car-manager::settings.general.forms.enabled_car_rental'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enabled_car_rental_helper'))
            )
            ->add(
                'enabled_car_sale',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('enabled_car_sale', true))
                    ->label(trans('plugins/car-manager::settings.general.forms.enabled_car_sale'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enabled_car_sale_helper'))
            )
            ->add(
                'enable_off_site_booking',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('enable_off_site_booking', true))
                    ->label(trans('plugins/car-manager::settings.general.forms.enable_off_site_booking'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enable_off_site_booking_helper'))
            )
            ->add(
                'enable_message_form',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('enable_message_form', true))
                    ->label(trans('plugins/car-manager::settings.general.forms.enable_message_form'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.enable_message_form_helper'))
            )
            ->add(
                'disable_one_way_rental',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('disable_one_way_rental', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.disable_one_way_rental'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.disable_one_way_rental_helper'))
            )
            ->add(
                'booking_number_format_description',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.general.forms.booking_number_format.title'))
                    ->content(
                        sprintf(
                            '<p class="text-muted small">%s</p>',
                            trans('plugins/car-manager::settings.general.forms.booking_number_format.description', ['format' => sprintf(
                                '<span class="sample-booking-number-prefix">%s</span>%s' .
                                '<span class="sample-booking-number-suffix">%s</span>',
                                setting('booking_number_prefix') ? setting('booking_number_prefix') . '-' : '',
                                config('plugins.car-manager.car-manager.default_number_start_number'),
                                setting('booking_number_suffix') ? '-' . setting('booking_number_suffix') : '',
                            )])
                        )
                    )
            )
            ->addOpenFieldset('booking_number_format_section', ['class' => 'form-fieldset d-flex gap-3'])
            ->add(
                'booking_number_prefix',
                TextField::class,
                TextFieldOption::make()
                    ->wrapperAttributes(['class' => 'position-relative w-full'])
                    ->label(trans('plugins/car-manager::settings.general.forms.booking_number_format.start_with'))
                    ->placeholder(trans('plugins/car-manager::settings.general.forms.booking_number_format.start_with_placeholder'))
                    ->value(get_car_manager_setting('booking_number_prefix'))
            )
            ->add(
                'booking_number_suffix',
                TextField::class,
                TextFieldOption::make()
                    ->wrapperAttributes(['class' => 'position-relative w-full'])
                    ->label(trans('plugins/car-manager::settings.general.forms.booking_number_format.end_with'))
                    ->placeholder(trans('plugins/car-manager::settings.general.forms.booking_number_format.end_with_placeholder'))
                    ->value(get_car_manager_setting('booking_number_suffix'))
            )
            ->addCloseFieldset('booking_number_format_section')
            ->add(
                'distance_unit',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.general.forms.distance_unit'))
                    ->choices(DistanceUnitEnum::labels())
                    ->selected(get_car_manager_setting('distance_unit', DistanceUnitEnum::MILES))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.distance_unit_helper'))
            )
            ->add(
                'owner_info_settings_title',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<h4>' . trans('plugins/car-manager::settings.general.forms.owner_info_settings_title') . '</h4>')
                    ->colspan(2)
            )
            ->add(
                'hide_owner_info',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('hide_owner_info', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.hide_owner_info'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.hide_owner_info_helper'))
            )
            ->add(
                'hide_owner_phone',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('hide_owner_phone', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.hide_owner_phone'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.hide_owner_phone_helper'))
            )
            ->add(
                'hide_owner_email',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('hide_owner_email', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.hide_owner_email'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.hide_owner_email_helper'))
            )
            ->add(
                'hide_owner_whatsapp',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(get_car_manager_setting('hide_owner_whatsapp', false))
                    ->label(trans('plugins/car-manager::settings.general.forms.hide_owner_whatsapp'))
                    ->helperText(trans('plugins/car-manager::settings.general.forms.hide_owner_whatsapp_helper'))
            );
    }
}
