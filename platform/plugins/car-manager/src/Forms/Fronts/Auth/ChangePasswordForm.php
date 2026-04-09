<?php

namespace Botble\CarManager\Forms\Fronts\Auth;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\PasswordField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Http\Requests\Fronts\Auth\ChangePasswordRequest;
use Botble\CarManager\Models\Customer;

class ChangePasswordForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Customer::class)
            ->setUrl(route('customer.change-password.post'))
            ->setValidatorClass(ChangePasswordRequest::class)
            ->contentOnly()
            ->add(
                'old_password',
                PasswordField::class,
                TextFieldOption::make()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.current_password'))
                    ->label(trans('plugins/car-manager::car-manager.src.current_password'))
                    ->required()
            )
            ->add(
                'password',
                PasswordField::class,
                TextFieldOption::make()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.new_password'))
                    ->label(trans('plugins/car-manager::car-manager.src.password'))
                    ->required()
            )
            ->add(
                'password_confirmation',
                PasswordField::class,
                TextFieldOption::make()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.confirm_password_label'))
                    ->label(trans('plugins/car-manager::car-manager.src.password_confirmation'))
                    ->required()
            )
            ->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.change_password'))
                    ->cssClass('btn btn-primary')
            );
    }
}
