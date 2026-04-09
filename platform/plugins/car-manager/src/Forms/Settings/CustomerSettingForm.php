<?php

namespace Botble\CarManager\Forms\Settings;

use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\Settings\CustomerSettingRequest;
use Botble\Setting\Forms\SettingForm;

class CustomerSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->setSectionTitle(trans('plugins/car-manager::settings.customer.title'))
            ->setSectionDescription(trans('plugins/car-manager::settings.customer.description'))
            ->setFormOptions([
                'class' => 'main-setting-form',
            ])
            ->setValidatorClass(CustomerSettingRequest::class)
            ->add(
                'enabled_customer_registration',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->value(CarManagerHelper::isEnabledCustomerRegistration())
                    ->label(trans('plugins/car-manager::settings.customer.forms.enabled_customer_registration'))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.enabled_customer_registration_helper'))
            )
            ->add(
                'verify_customer_email',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.customer.forms.verify_customer_email'))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.verify_customer_email_helper'))
                    ->value($verifyEmail = CarManagerHelper::isEnabledEmailVerification())
            )
            ->addOpenCollapsible('verify_customer_email', '1', $verifyEmail)
            ->add(
                'customer_verification_expire_minutes',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.customer.forms.verification_expire_minutes'))
                    ->value(setting('car_manager_customer_verification_expire_minutes', config('plugins.car-manager.general.verification_expire_minutes', 60)))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.verification_expire_minutes_helper'))
                    ->min(1)
                    ->max(10080)
                    ->step(1)
            )
            ->addCloseCollapsible('verify_customer_email', '1')
            ->add(
                'show_terms_and_policy_acceptance_checkbox',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->defaultValue((bool) get_car_manager_setting('show_terms_and_policy_acceptance_checkbox', true))
                    ->label(trans('plugins/car-manager::settings.customer.forms.show_terms_checkbox'))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.show_terms_checkbox_helper'))
            )
            ->add(
                'max_filesize_upload_by_vendor',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.customer.forms.max_upload_filesize'))
                    ->value(CarManagerHelper::maxFilesizeUploadByVendor())
                    ->placeholder(trans('plugins/car-manager::settings.customer.forms.max_upload_filesize_placeholder', [
                        'size' => CarManagerHelper::maxFilesizeUploadByVendor(),
                    ]))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.max_upload_filesize_helper'))
            )
            ->add(
                'max_post_images_upload_by_vendor',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.customer.forms.max_post_images_upload_by_vendor'))
                    ->value(CarManagerHelper::maxPostImagesUploadByVendor())
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.max_post_images_upload_by_vendor_helper'))
            )
            ->add(
                'car_manager_customer_default_avatar',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.customer.forms.default_avatar'))
                    ->helperText(trans('plugins/car-manager::settings.customer.forms.default_avatar_helper'))
                    ->value(setting('car_manager_customer_default_avatar'))
            );
    }
}
