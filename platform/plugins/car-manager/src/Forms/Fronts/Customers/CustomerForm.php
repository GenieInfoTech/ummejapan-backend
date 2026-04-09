<?php

namespace Botble\CarManager\Forms\Fronts\Customers;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\DatePickerFieldOption;
use Botble\Base\Forms\FieldOptions\EmailFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\DateField;
use Botble\Base\Forms\Fields\EmailField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Http\Requests\Fronts\Customers\EditCustomerRequest;
use Botble\CarManager\Models\Customer;
use Botble\Theme\FormFront;

class CustomerForm extends FormFront
{
    public function setup(): void
    {
        $this
            ->model(Customer::class)
            ->setUrl(route('customer.profile.post'))
            ->setValidatorClass(EditCustomerRequest::class)
            ->contentOnly()
            ->columns()
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.full_name_label'))
                    ->colspan(2)
                    ->required()
            )
            ->add(
                'email',
                EmailField::class,
                EmailFieldOption::make()
                    ->disabled()
            )
            ->add(
                'phone',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.phone'))
            )
            ->add(
                'dob',
                DateField::class,
                DatePickerFieldOption::make()
                    ->defaultValue(null)
                    ->colspan(2)
                    ->label(trans('plugins/car-manager::car-manager.src.date_of_birth'))
            )
            ->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.update'))
                    ->cssClass('btn btn-primary')
            );
    }
}
