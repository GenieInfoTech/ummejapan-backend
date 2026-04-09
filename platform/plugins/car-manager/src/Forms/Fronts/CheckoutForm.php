<?php

namespace Botble\CarManager\Forms\Fronts;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\MultiChecklistFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\MultiCheckListField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\TextField;
use Botble\CarManager\Http\Requests\Fronts\CheckoutRequest;
use Botble\CarManager\Models\Service;
use Botble\Theme\FormFront;

class CheckoutForm extends FormFront
{
    public function setup(): void
    {
        $customer = auth('customer')->user();

        $services = Service::query()->select(['id', 'name', 'price'])->wherePublished()->get();

        $serviceOptions = [];

        foreach ($services as $service) {
            $serviceOptions[$service->id] = $service->name . ' - ' . format_price($service->price);
        }

        $this
            ->setUrl(route('public.checkout.post'))
            ->setValidatorClass(CheckoutRequest::class)
            ->contentOnly()
            ->columns()
            ->when($customer, function (CheckoutForm $form) use ($customer): void {
                $form->add(
                    'customer_id',
                    'hidden',
                    TextFieldOption::make()
                        ->value($customer->getKey())
                );
            }, function (CheckoutForm $form): void {
                $form->add(
                    'login_html',
                    HtmlField::class,
                    HtmlFieldOption::make()
                        ->content(view('plugins/car-manager::checkouts.partials.login'))
                        ->colspan(2)
                );
            })
            ->add(
                'customer_name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.full_name_label'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.enter_full_name'))
                    ->colspan(2)
                    ->required()
                    ->when($customer, function (TextFieldOption $option) use ($customer): void {
                        $option->value($customer->name);
                    })
            )
            ->add(
                'customer_email',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.email'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.enter_email'))
                    ->required()
                    ->when($customer, function (TextFieldOption $option) use ($customer): void {
                        $option->value($customer->email);
                    })
            )
            ->add(
                'customer_phone',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.phone'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.enter_phone'))
                    ->required()
                    ->when($customer, function (TextFieldOption $option) use ($customer): void {
                        $option->value($customer->phone);
                    })
            )
            ->when(! $customer, function (CheckoutForm $form): void {
                $form->add(
                    'is_register',
                    OnOffCheckboxField::class,
                    OnOffFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.src.register_with_above_info'))
                        ->colspan(2)
                )
                    ->add('register_html_open', HtmlField::class, HtmlFieldOption::make()->content('<div class="row w-100" style="display:none;" id="register-form">'))
                    ->add(
                        'password',
                        'password',
                        TextFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.src.password'))
                            ->placeholder(trans('plugins/car-manager::car-manager.src.enter_password'))
                            ->colspan(1)
                    )
                    ->add(
                        'password_confirmation',
                        'password',
                        TextFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.src.confirm_password'))
                            ->placeholder(trans('plugins/car-manager::car-manager.src.enter_password_again'))
                            ->colspan(1)
                    )
                    ->add('register_html_close', HtmlField::class, HtmlFieldOption::make()->content('</div>'));
            })
            ->add(
                'service_ids[]',
                MultiCheckListField::class,
                MultiChecklistFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.additional_services'))
                    ->choices($serviceOptions)
                    ->selected($this->model['serviceIds'] ?? [])
                    ->colspan(2)
            )
            ->add(
                'payment_methods',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content(
                        view(
                            'plugins/car-manager::checkouts.partials.payment-methods',
                            [
                                'totalAmount' => $this->model['totalAmount'],
                                'taxAmount' => $this->model['taxAmount'] ?? 0,
                                'taxTitle' => $this->model['taxTitle'] ?? '',
                                'subtotal' => $this->model['amount'] ?? 0,
                                'couponAmount' => $this->model['couponAmount'] ?? 0,
                                'couponCode' => $this->model['couponCode'] ?? '',
                            ]
                        )
                    )
                    ->colspan(2)
            )
            ->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.checkout'))
                    ->cssClass('btn btn-primary')
                    ->colspan(2)
            );
    }
}
