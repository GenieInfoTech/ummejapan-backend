<?php

namespace Botble\CarManager\Forms\Fronts\Auth;

use Botble\Base\Facades\Html;
use Botble\Base\Forms\FieldOptions\CheckboxFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\Fields\EmailField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\PasswordField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\EmailFieldOption;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\TextFieldOption;
use Botble\CarManager\Http\Requests\Fronts\Auth\LoginRequest;
use Botble\CarManager\Models\Customer;

class LoginForm extends AuthForm
{
    public static function formTitle(): string
    {
        return trans('plugins/car-manager::car-manager.src.customer_login_form');
    }

    public function setup(): void
    {
        parent::setup();

        $this
            ->setUrl(route('customer.login.post'))
            ->setValidatorClass(LoginRequest::class)
            ->icon('ti ti-lock')
            ->heading(trans('plugins/car-manager::car-manager.src.login_to_account'))
            ->description(trans('plugins/car-manager::car-manager.src.personal_data_usage'))
            ->when(
                theme_option('login_background'),
                fn (AuthForm $form, string $background) => $form->banner($background)
            )
            ->add(
                'email',
                EmailField::class,
                EmailFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.email_address'))
                    ->icon('ti ti-mail')
            )
            ->add(
                'password',
                PasswordField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.password'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.password'))
                    ->icon('ti ti-lock')
            )
            ->add('openRow', HtmlField::class, [
                'html' => '<div class="row g-0 mb-3">',
            ])
            ->add(
                'remember',
                OnOffCheckboxField::class,
                CheckboxFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.remember_me'))
                    ->wrapperAttributes(['class' => 'col-6'])
            )
            ->add(
                'forgot_password',
                HtmlField::class,
                [
                    'html' => Html::link(route('customer.password.reset'), trans('plugins/car-manager::car-manager.src.forgot_password_link'), attributes: ['class' => 'text-decoration-underline']),
                    'wrapper' => [
                        'class' => 'col-6 text-end',
                    ],
                ]
            )
            ->add('closeRow', HtmlField::class, [
                'html' => '</div>',
            ])
            ->submitButton(trans('plugins/car-manager::car-manager.src.login'), 'ti ti-arrow-narrow-right')
            ->when(CarManagerHelper::isEnabledCustomerRegistration(), function (LoginForm $form): void {
                $form->add(
                    'register',
                    HtmlField::class,
                    HtmlFieldOption::make()
                        ->view('plugins/car-manager::customers.includes.register-link')
                );
            })
            ->add('filters', HtmlField::class, [
                'html' => apply_filters(BASE_FILTER_AFTER_LOGIN_OR_REGISTER_FORM, null, Customer::class),
            ]);
    }
}
