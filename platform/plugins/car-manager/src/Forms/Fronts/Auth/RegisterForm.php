<?php

namespace Botble\CarManager\Forms\Fronts\Auth;

use Botble\Base\Facades\Html;
use Botble\Base\Forms\FieldOptions\CheckboxFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\RadioFieldOption;
use Botble\Base\Forms\Fields\EmailField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\PasswordField;
use Botble\Base\Forms\Fields\PhoneNumberField;
use Botble\Base\Forms\Fields\RadioField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\EmailFieldOption;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\PhoneNumberFieldOption;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\TextFieldOption;
use Botble\CarManager\Http\Requests\Fronts\Auth\RegisterRequest;
use Botble\CarManager\Models\Customer;
use Botble\Theme\Facades\Theme;

class RegisterForm extends AuthForm
{
    public static function formTitle(): string
    {
        return trans('plugins/car-manager::car-manager.src.customer_register_form');
    }

    public function setup(): void
    {
        parent::setup();

        $this
            ->setUrl(route('customer.register.post'))
            ->setValidatorClass(RegisterRequest::class)
            ->icon('ti ti-user-plus')
            ->heading(trans('plugins/car-manager::car-manager.src.register_account'))
            ->description(trans('plugins/car-manager::car-manager.src.personal_data_usage'))
            ->when(
                theme_option('register_background'),
                fn (AuthForm $form, string $background) => $form->banner($background)
            )
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.full_name'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.full_name_placeholder'))
                    ->icon('ti ti-user')
            )
            ->add(
                'email',
                EmailField::class,
                EmailFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email'))
                    ->required()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.your_email'))
                    ->icon('ti ti-mail')
                    ->addAttribute('autocomplete', 'email')
            )
            ->add(
                'phone',
                PhoneNumberField::class,
                PhoneNumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.phone_optional'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.phone_number'))
                    ->withCountryCodeSelection()
                    ->addAttribute('autocomplete', 'tel')
            )
            ->add(
                'password',
                PasswordField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.password'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.password'))
                    ->icon('ti ti-lock')
            )
            ->add(
                'password_confirmation',
                PasswordField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.password_confirmation'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.password_confirmation'))
                    ->icon('ti ti-lock')
            )
            ->when(CarManagerHelper::isMultiVendorEnabled(), function (RegisterForm $form): void {
                $form->add(
                    'is_vendor',
                    RadioField::class,
                    RadioFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.src.register_as'))
                        ->choices([0 => trans('plugins/car-manager::car-manager.src.i_am_customer'), 1 => trans('plugins/car-manager::car-manager.src.i_am_dealer')])
                        ->defaultValue(0)
                );
            })
            ->when(get_car_manager_setting('show_terms_and_policy_acceptance_checkbox', true), function (RegisterForm $form): void {
                $form->add(
                    'agree_terms_and_policy',
                    OnOffCheckboxField::class,
                    CheckboxFieldOption::make()
                        ->when(
                            $privacyPolicyUrl = Theme::termAndPrivacyPolicyUrl(),
                            function (CheckboxFieldOption $fieldOption, string $url): void {
                                $fieldOption->label(trans('plugins/car-manager::car-manager.src.agree_terms_link', ['link' => Html::link($url, trans('plugins/car-manager::car-manager.src.terms_and_privacy'), attributes: ['class' => 'text-decoration-underline', 'target' => '_blank'])]));
                            }
                        )
                        ->when(! $privacyPolicyUrl, function (CheckboxFieldOption $fieldOption): void {
                            $fieldOption->label(trans('plugins/car-manager::car-manager.src.agree_terms'));
                        })
                );
            })
            ->submitButton(trans('plugins/car-manager::car-manager.src.register'), 'ti ti-arrow-narrow-right')
            ->add(
                'login',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->view('plugins/car-manager::customers.includes.login-link')
            )
            ->add('filters', HtmlField::class, [
                'html' => apply_filters(BASE_FILTER_AFTER_LOGIN_OR_REGISTER_FORM, null, Customer::class),
            ]);
    }
}
