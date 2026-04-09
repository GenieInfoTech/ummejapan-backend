<?php

namespace Botble\CarManager\Http\Controllers\Customers;

use Botble\ACL\Traits\SendsPasswordResetEmails;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\Fronts\Auth\ForgotPasswordForm;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends BaseController
{
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('customer.guest');
    }

    public function showLinkRequestForm()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.forgot_password'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.login'), route('customer.password.reset'));

        return Theme::scope(
            'car-manager.customers.passwords.email',
            ['form' => ForgotPasswordForm::create()],
            'plugins/car-manager::themes.customers.passwords.email'
        )->render();
    }

    public function broker(): PasswordBroker
    {
        return Password::broker('customers');
    }
}
