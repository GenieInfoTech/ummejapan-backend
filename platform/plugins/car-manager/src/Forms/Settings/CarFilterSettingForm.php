<?php

namespace Botble\CarManager\Forms\Settings;

use Botble\Base\Forms\FieldOptions\MultiChecklistFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\Fields\MultiCheckListField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\Settings\CarFilterSettingRequest;
use Botble\Setting\Forms\SettingForm;

class CarFilterSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->setSectionTitle(trans('plugins/car-manager::settings.car_filter.title'))
            ->setSectionDescription(trans('plugins/car-manager::settings.car_filter.description'))
            ->setValidatorClass(CarFilterSettingRequest::class)
            ->setFormOptions([
                'class' => 'main-setting-form',
            ])
            ->add(
                'enabled_car_filter',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label(trans('plugins/car-manager::settings.car_filter.forms.enable_car_filter'))
                    ->value(CarManagerHelper::isEnabledCarFilter())
            )
            ->add(
                'filter_cars_by[]',
                MultiCheckListField::class,
                MultiChecklistFieldOption::make()
                    ->collapsible('enabled_car_filter', 1, CarManagerHelper::isEnabledCarFilter())
                    ->label(trans('plugins/car-manager::settings.car_filter.forms.filter_cars_by'))
                    ->choices([
                        'vehicle_condition' => trans('plugins/car-manager::settings.car_filter.forms.vehicle_condition'),
                        'locations' => trans('plugins/car-manager::settings.car_filter.forms.locations'),
                        'prices' => trans('plugins/car-manager::settings.car_filter.forms.prices'),
                        'horsepower' => trans('plugins/car-manager::settings.car_filter.forms.horsepower'),
                        'rental_types' => trans('plugins/car-manager::settings.car_filter.forms.rental_types'),
                        'year' => trans('plugins/car-manager::settings.car_filter.forms.year'),
                        'mileage' => trans('plugins/car-manager::settings.car_filter.forms.mileage'),
                        'makes' => trans('plugins/car-manager::settings.car_filter.forms.makes'),
                        'categories' => trans('plugins/car-manager::settings.car_filter.forms.categories'),
                        'colors' => trans('plugins/car-manager::settings.car_filter.forms.colors'),
                        'seats' => trans('plugins/car-manager::settings.car_filter.forms.seats'),
                        'doors' => trans('plugins/car-manager::settings.car_filter.forms.doors'),
                        'types' => trans('plugins/car-manager::settings.car_filter.forms.types'),
                        'transmissions' => trans('plugins/car-manager::settings.car_filter.forms.transmissions'),
                        'fuels' => trans('plugins/car-manager::settings.car_filter.forms.fuels'),
                        'amenities' => trans('plugins/car-manager::settings.car_filter.forms.amenities'),
                        'review_scores' => trans('plugins/car-manager::settings.car_filter.forms.review_scores'),
                        'addresses' => trans('plugins/car-manager::settings.car_filter.forms.addresses'),
                        'drive_types' => trans('plugins/car-manager::settings.car_filter.forms.drive_types'),
                        'cylinders' => trans('plugins/car-manager::settings.car_filter.forms.cylinders'),
                    ])
                    ->selected(CarManagerHelper::getCarsFilterBy())
            );
    }
}
