<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Forms\FieldOptions\DatePickerFieldOption;
use Botble\Base\Forms\FieldOptions\EmailFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\PhoneNumberFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\DatePickerField;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\PhoneNumberField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Enums\CustomerStatusEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\StoreCustomerRequest;
use Botble\CarManager\Models\Customer;

class CustomerForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Customer::class)
            ->setValidatorClass(StoreCustomerRequest::class)
            ->setFormOption('template', 'plugins/car-manager::customers.form')
            ->withCustomFields()
            ->columns()
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.name'))
                    ->required()
                    ->maxLength(120)
                    ->colspan(2)
            )
            ->add(
                'email',
                TextField::class,
                EmailFieldOption::make()
                    ->required()
                    ->colspan(1)
            )
            ->add(
                'phone',
                PhoneNumberField::class,
                PhoneNumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.phone'))
                    ->placeholder(trans('plugins/car-manager::car-manager.customer.forms.phone_placeholder'))
                    ->withCountryCodeSelection()
                    ->colspan(1)
            )
            ->add(
                'whatsapp',
                PhoneNumberField::class,
                PhoneNumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.whatsapp'))
                    ->placeholder(trans('plugins/car-manager::car-manager.customer.forms.whatsapp_placeholder'))
                    ->withCountryCodeSelection()
                    ->colspan(1)
            )
            ->add(
                'dob',
                DatePickerField::class,
                DatePickerFieldOption::make()
                    ->defaultValue(null)
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.dob'))
                    ->colspan(1)
            )
            ->when($this->getModel()->getKey(), function (CustomerForm $form): void {
                $form->add(
                    'is_change_password',
                    OnOffField::class,
                    OnOffFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.customer.forms.change_password'))
                        ->defaultValue(0)
                        ->colspan(2)
                );
            })
            ->add(
                'password',
                'password',
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.password'))
                    ->collapsible('is_change_password', 1, ! $this->getModel()->exists || $this->getModel()->is_change_password)
                    ->required()
                    ->maxLength(60)
                    ->colspan(1)
            )
            ->add(
                'password_confirmation',
                'password',
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.customer.forms.password_confirmation'))
                    ->collapsible('is_change_password', 1, ! $this->getModel()->exists || $this->getModel()->is_change_password)
                    ->required()
                    ->maxLength(60)
                    ->colspan(1)
            )
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(CustomerStatusEnum::labels()))
            ->when(CarManagerHelper::isMultiVendorEnabled(), function (CustomerForm $form): void {
                $form->add(
                    'is_vendor',
                    OnOffField::class,
                    OnOffFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.customer.forms.is_vendor'))
                        ->defaultValue(0)
                );
            })
            ->add('avatar', MediaImageField::class)
            ->setBreakFieldPoint('status');
    }
}
