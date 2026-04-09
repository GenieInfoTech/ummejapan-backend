<?php

namespace Botble\CarManager\Forms\Fronts\Auth;

use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\PasswordField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\EmailFieldOption;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\TextFieldOption;
use Botble\CarManager\Http\Requests\Fronts\Auth\ResetPasswordRequest;

class ResetPasswordForm extends AuthForm
{
    public static function formTitle(): string
    {
        return trans('plugins/car-manager::car-manager.src.customer_reset_password_form');
    }

    public function setup(): void
    {
        parent::setup();

        $this
            ->setUrl(route('customer.password.reset.post'))
            ->icon('ti ti-lock')
            ->setValidatorClass(ResetPasswordRequest::class)
            ->heading(trans('plugins/car-manager::car-manager.src.reset_password'))
            ->add(
                'token',
                'hidden',
                TextFieldOption::make()
                    ->value($this->request->route('token'))
            )
            ->add(
                'email',
                TextField::class,
                EmailFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email_address'))
                    ->value($this->request->input('email'))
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
            ->add(
                'password_confirmation',
                PasswordField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.password_confirmation'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.password_confirmation'))
                    ->icon('ti ti-lock')
            )
            ->submitButton(trans('plugins/car-manager::car-manager.src.reset_password'))
            ->add('back_to_login', HtmlField::class, [
                'html' => sprintf(
                    '<div class="mt-3 text-center"><a href="%s" class="text-decoration-underline">%s</a></div>',
                    route('customer.login'),
                    trans('plugins/car-manager::car-manager.src.back_to_login')
                ),
            ]);
    }
}
