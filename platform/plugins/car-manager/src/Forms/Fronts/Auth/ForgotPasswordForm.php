<?php

namespace Botble\CarManager\Forms\Fronts\Auth;

use Botble\Base\Forms\Fields\EmailField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\EmailFieldOption;
use Botble\CarManager\Http\Requests\Fronts\Auth\ForgotPasswordRequest;

class ForgotPasswordForm extends AuthForm
{
    public static function formTitle(): string
    {
        return trans('plugins/car-manager::car-manager.src.customer_forgot_password_form');
    }

    public function setup(): void
    {
        parent::setup();

        $this
            ->setUrl(route('customer.password.request'))
            ->setValidatorClass(ForgotPasswordRequest::class)
            ->icon('ti ti-lock-question')
            ->heading(trans('plugins/car-manager::car-manager.src.forgot_password'))
            ->description(trans('plugins/car-manager::car-manager.src.forgot_password_description'))
            ->add(
                'email',
                EmailField::class,
                EmailFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.email_address'))
                    ->icon('ti ti-mail')
            )
            ->submitButton(trans('plugins/car-manager::car-manager.src.send_reset_link'))
            ->add('back_to_login', HtmlField::class, [
                'html' => sprintf(
                    '<div class="mt-3 text-center"><a href="%s" class="text-decoration-underline">%s</a></div>',
                    route('customer.login'),
                    trans('plugins/car-manager::car-manager.src.back_to_login')
                ),
            ]);
    }
}
