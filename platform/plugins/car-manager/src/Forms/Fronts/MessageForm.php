<?php

namespace Botble\CarManager\Forms\Fronts;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\EmailFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\EmailField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Http\Requests\Fronts\MessageRequest;
use Botble\Theme\FormFront;

class MessageForm extends FormFront
{
    public static function formTitle(): string
    {
        return trans('plugins/car-manager::message.form_name');
    }

    public function setup(): void
    {
        $customer = auth('customer')->user();

        $this
            ->contentOnly()
            ->setValidatorClass(MessageRequest::class)
            ->setUrl(route('car-manager.message', $this->model['car_id']))
            ->setFormOption('class', 'bb-car-manager-message-form')
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.name'))
                    ->required()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.your_name'))
                    ->disabled((bool) $customer?->name)
                    ->value($customer?->name),
            )
            ->add(
                'email',
                EmailField::class,
                EmailFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email'))
                    ->required()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.your_email_address'))
                    ->disabled((bool) $customer?->email)
                    ->value($customer?->email),
            )
            ->add(
                'content',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.message'))
                    ->required()
                    ->placeholder(trans('plugins/car-manager::car-manager.src.type_your_message'))
                    ->value(trans('plugins/car-manager::car-manager.src.default_message'))
                    ->rows(5)
            )
            ->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.send_message'))
                    ->attributes(['class' => 'btn btn-primary'])
            );
    }
}
