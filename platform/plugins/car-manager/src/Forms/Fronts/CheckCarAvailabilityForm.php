<?php

namespace Botble\CarManager\Forms\Fronts;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\DateField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\Theme\Facades\Theme;
use Botble\Theme\FormFront;

class CheckCarAvailabilityForm extends FormFront
{
    public function setup(): void
    {
        Theme::asset()->add('booking-css', 'vendor/core/plugins/car-manager/css/front-booking-form.css', version: get_cms_version());

        $this
            ->contentOnly()
            ->setMethod('GET')
            ->setUrl(route('public.cars'))
            ->setFormOption('class', 'check-car-availability-form')
            ->columns(4)
            ->add(
                'pickup_location',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.pickup_location'))
                    ->choices($locationOptions = CarManagerHelper::getLocations())
            )
            ->when(! get_car_manager_setting('disable_one_way_rental', false), function ($form) use ($locationOptions): void {
                $form->add(
                    'drop_off_location',
                    SelectField::class,
                    SelectFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.src.drop_off_location'))
                        ->choices($locationOptions)
                );
            })
            ->add(
                'rental_start_date',
                DateField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.start_date'))
            )
            ->add(
                'rental_end_date',
                DateField::class,
                TextFieldOption::make()->label(trans('plugins/car-manager::car-manager.src.end_date'))
            )->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->cssClass('btn btn-primary')
                    ->label(trans('plugins/car-manager::car-manager.src.check_availability'))
            );
    }
}
