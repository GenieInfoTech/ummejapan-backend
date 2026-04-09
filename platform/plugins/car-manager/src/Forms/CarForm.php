<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Facades\Assets;
use Botble\Base\Forms\FieldOptions\AutocompleteFieldOption;
use Botble\Base\Forms\FieldOptions\CheckboxFieldOption;
use Botble\Base\Forms\FieldOptions\ContentFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\IsFeaturedFieldOption;
use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\SortOrderFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\FieldOptions\TagFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\AutocompleteField;
use Botble\Base\Forms\Fields\EditorField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\MediaImagesField;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TagField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\Fields\TreeCategoryField;
use Botble\Base\Forms\FormAbstract;
use Botble\Base\Forms\FormFieldOptions;
use Botble\CarManager\Enums\CarConditionEnum;
use Botble\CarManager\Enums\CarForSaleStatusEnum;
use Botble\CarManager\Enums\CarRentalTypeEnum;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Http\Requests\CarRequest;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarAmenity;
use Botble\CarManager\Models\CarCategory;
use Botble\CarManager\Models\CarColor;
use Botble\CarManager\Models\CarFuel;
use Botble\CarManager\Models\CarMake;
use Botble\CarManager\Models\CarTag;
use Botble\CarManager\Models\CarTransmission;
use Botble\CarManager\Models\CarType;
use Botble\CarManager\Models\Currency;
use Botble\CarManager\Models\Tax;
use Botble\CarManager\Services\GetCategoriesWithChildrenService;
use Botble\Location\Fields\Options\SelectLocationFieldOption;
use Botble\Location\Fields\SelectLocationField;

class CarForm extends FormAbstract
{
    public function setup(): void
    {
        Assets::addScriptsDirectly('vendor/core/plugins/car-manager/js/car-form.js')
            ->addScripts(['input-mask']);

        $model = $this->getModel();

        $carTags = CarTag::query()->wherePublished()->pluck('name', 'id')->all();
        $selectedTags = [];

        if ($carTags && $model) {
            $selectedTags = $model->tags->pluck('id')->all();
        }

        /**
         * @var GetCategoriesWithChildrenService $getCategoriesWithChildrenService
         */
        $getCategoriesWithChildrenService = app(GetCategoriesWithChildrenService::class);
        $categoriesWithChildren = $getCategoriesWithChildrenService->execute();

        $carColors = CarColor::query()->select(['id', 'name'])->wherePublished()->orderBy('order')->pluck('name', 'id')->all();
        $selectedColors = [];

        if ($carColors && $model) {
            $selectedColors = $model->colors->pluck('id')->all();
        }

        $carAmenities = CarAmenity::query()->wherePublished()->oldest('order')->pluck('name', 'id')->all();
        $selectedAmenities = [];

        if ($carAmenities && $model) {
            $selectedAmenities = $model->amenities->pluck('id')->all();
        }

        $taxes = Tax::query()
            ->selectRaw('CONCAT(name, " (", FORMAT(percentage, 2), "%)") as name, id')
            ->wherePublished()
            ->pluck('name', 'id')
            ->all();

        $currencies = Currency::query()->latest('is_default')->oldest('id')->pluck('title', 'id')->all();

        $carPurposes = [];

        if (CarManagerHelper::isRentalBookingEnabled()) {
            $carPurposes['rent'] = trans('plugins/car-manager::car-manager.car.forms.for_rent');
        }
        if (get_car_manager_setting('enabled_car_sale', true)) {
            $carPurposes['sale'] = trans('plugins/car-manager::car-manager.car.forms.for_sale');
        }

        $carPurpose = old('car_purpose', $this->getModel() && $this->getModel()->is_for_sale ? 'sale' : 'rent');

        if ($carPurpose == 'rent' && ! CarManagerHelper::isRentalBookingEnabled()) {
            $carPurpose = 'sale';
        }

        if ($carPurpose == 'sale' && ! get_car_manager_setting('enabled_car_sale', true)) {
            if (CarManagerHelper::isRentalBookingEnabled()) {
                $carPurpose = 'rent';
            } else {
                $carPurpose = null;
            }
        }

        $this
            ->model(Car::class)
            ->setValidatorClass(CarRequest::class)
            ->withCustomFields()
            ->columns()
            ->template('plugins/car-manager::cars.form')
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.name'))
                    ->colspan(2)
                    ->required()
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.name'))
            )
            ->add(
                'description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.description'))
                    ->colspan(2)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.description'))
            )
            ->add('content', EditorField::class, ContentFieldOption::make()->colspan(2))
            ->when(
                is_plugin_active('location'),
                fn (FormAbstract $form) => $form
                    ->add('location_divider', HtmlField::class, HtmlFieldOption::make()->content('<div class="col-lg-12">'))
                    ->add(
                        'location_data',
                        SelectLocationField::class,
                        SelectLocationFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.car.forms.location'))
                    )
                    ->add('location_divider_end', HtmlField::class, HtmlFieldOption::make()->content('</div>'))
            )
            ->when(
                ! is_plugin_active('location'),
                fn (FormAbstract $form) => $form->add(
                    'location',
                    TextField::class,
                    TextFieldOption::make()
                        ->colspan(2)
                        ->label(trans('plugins/car-manager::car-manager.car.forms.location'))
                        ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.location'))
                )
            )
            ->add(
                'address',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.address'))
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.address'))
                    ->helperText(trans('plugins/car-manager::car-manager.car.forms.address_helper'))
                    ->maxLength(255)
            )
            ->add(
                'latitude',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Latitude'))
                    ->placeholder(__('e.g. 40.7128'))
                    ->helperText(__('Optional. Used for map pin placement.'))
            )
            ->add(
                'longitude',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Longitude'))
                    ->placeholder(__('e.g. -74.0060'))
                    ->helperText(__('Optional. Used for map pin placement.'))
            )
            ->add(
                'car_type_divider',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('')
                    ->colspan(2)
            )
            ->add('currency_id', 'customSelect', [
                'label' => trans('plugins/car-manager::car-manager.car.forms.currency'),
                'attr' => [
                    'class' => 'select-full',
                ],
                'choices' => $currencies,
            ])
            ->when(count($carPurposes) === 2, function () use ($carPurposes, $carPurpose): void {
                $this
                    ->add(
                        'car_purpose',
                        SelectField::class,
                        SelectFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.car.forms.car_purpose'))
                            ->choices($carPurposes)
                            ->defaultValue($carPurpose)
                            ->selected($carPurpose)
                    );
            })
            ->addOpenCollapsible('car_purpose', 'rent', $carPurpose, attributes: ['class' => 'form-fieldset col-lg-12'])
            ->add(
                'rental_info_divider',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<h4>' . trans('plugins/car-manager::car-manager.car.forms.rental_information') . '</h4>')
                    ->colspan(2)
            )
            ->add(
                'rental_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->choices(CarRentalTypeEnum::labels())
                    ->label(trans('plugins/car-manager::car-manager.car.forms.rental_type'))
                    ->required()
            )
            ->add(
                'rental_rate',
                TextField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.rental_rate'))
                    ->attributes([
                        'class' => 'input-mask-number form-control',
                        'step' => 'any',
                        'data-thousands-separator' => get_car_manager_setting('thousands_separator', ','),
                        'data-decimal-separator' => get_car_manager_setting('decimal_separator', '.'),
                        'placeholder' => trans('plugins/car-manager::car-manager.car.placeholders.rental_rate'),
                    ])
                    ->required()
            )
            ->add(
                'tax_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.tax'))
                    ->choices($taxes)
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.select_tax'))
            )
            ->when(
                get_car_manager_setting('enable_off_site_booking', true),
                fn (FormAbstract $form) => $form->add(
                    'external_booking_url',
                    TextField::class,
                    TextFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.car.forms.external_booking_url'))
                        ->helperText(trans('plugins/car-manager::car-manager.car.forms.external_booking_url_helper'))
                        ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.external_booking_url'))
                )
            )
            ->addCloseCollapsible('car_purpose', 'rent')

            // Selling Information (shown when car_purpose is 'sale')
            ->addOpenCollapsible('car_purpose', 'sale', $carPurpose, attributes: ['class' => 'form-fieldset col-lg-12'])
            ->add(
                'selling_info_divider',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->content('<h4>' . trans('plugins/car-manager::car-manager.car.forms.selling_information') . '</h4>')
                    ->colspan(2)
            )
            ->add(
                'sale_price',
                TextField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.sale_price'))
                    ->attributes([
                        'class' => 'input-mask-number form-control',
                        'step' => 'any',
                        'data-thousands-separator' => get_car_manager_setting('thousands_separator', ','),
                        'data-decimal-separator' => get_car_manager_setting('decimal_separator', '.'),
                        'placeholder' => trans('plugins/car-manager::car-manager.car.placeholders.sale_price'),
                    ])
                    ->required()
            )
            ->add(
                'condition',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.condition'))
                    ->choices(CarConditionEnum::labels())
                    ->defaultValue(CarConditionEnum::NEW)
                    ->required()
            )
            ->add(
                'ownership_history',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.ownership_history'))
                    ->attributes([
                        'placeholder' => trans('plugins/car-manager::car-manager.car.placeholders.ownership_history'),
                    ])
            )
            ->add(
                'warranty_information',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.warranty_information'))
                    ->attributes([
                        'rows' => 3,
                        'placeholder' => trans('plugins/car-manager::car-manager.car.placeholders.warranty_information'),
                    ])
            )
            ->add(
                'sale_status',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.sale_status'))
                    ->choices(CarForSaleStatusEnum::labels())
                    ->required()
            )
            ->addCloseCollapsible('car_purpose', 'sale')
            ->add(
                'make_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->choices(CarMake::query()->wherePublished()->oldest('order')->pluck('name', 'id')->all())
                    ->label(trans('plugins/car-manager::car-manager.car.forms.make'))
                    ->when(is_in_admin(true), function (FormFieldOptions $option): void {
                        $option->helperText(trans('plugins/car-manager::car-manager.car.forms.add_new_attribute', [
                            'url' => route('car-manager.car-makes.create'),
                        ]));
                    })
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.none'))
            )
            ->add(
                'vehicle_type_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->choices(CarType::query()->wherePublished()->oldest('order')->pluck('name', 'id')->all())
                    ->label(trans('plugins/car-manager::car-manager.car.forms.vehicle_type'))
                    ->when(is_in_admin(true), function (FormFieldOptions $option): void {
                        $option->helperText(trans('plugins/car-manager::car-manager.car.forms.add_new_attribute', [
                            'url' => route('car-manager.car-types.create'),
                        ]));
                    })
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.none'))
            )
            ->add(
                'transmission_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->choices(CarTransmission::query()->wherePublished()->oldest('order')->pluck('name', 'id')->all())
                    ->label(trans('plugins/car-manager::car-manager.car.forms.transmission'))
                    ->when(is_in_admin(true), function (FormFieldOptions $option): void {
                        $option->helperText(trans('plugins/car-manager::car-manager.car.forms.add_new_attribute', [
                            'url' => route('car-manager.car-transmissions.create'),
                        ]));
                    })
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.none'))
            )
            ->add(
                'fuel_type_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->choices(CarFuel::query()->wherePublished()->oldest('order')->pluck('name', 'id')->all())
                    ->label(trans('plugins/car-manager::car-manager.car.forms.fuel_type'))
                    ->when(is_in_admin(true), function (FormFieldOptions $option): void {
                        $option->helperText(trans('plugins/car-manager::car-manager.car.forms.add_new_attribute', [
                            'url' => route('car-manager.car-fuels.create'),
                        ]));
                    })
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.none'))
            )
            ->add(
                'license_plate',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.license_plate'))
                    ->maxLength(20)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.license_plate'))
            )
            ->add(
                'vin',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.vin'))
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.vin'))
            )
            ->add(
                'year',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.year'))
                    ->maxLength(5)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.year'))
            )
            ->add(
                'mileage',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.' . (CarManagerHelper::isUsingMiles() ? 'mileage' : 'kilometers')))
                    ->maxLength(5)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.' . (CarManagerHelper::isUsingMiles() ? 'mileage' : 'kilometers')))
            )
            ->add(
                'horsepower',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.horsepower'))
                    ->min(0)
                    ->step(0.1)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.horsepower'))
            )
            ->add(
                'number_of_seats',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.number_of_seats'))
                    ->min(0)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.number_of_seats'))
            )
            ->add(
                'number_of_doors',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.number_of_doors'))
                    ->min(0)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.number_of_doors'))
            )
            ->add(
                'drive_type',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.drive_type'))
                    ->choices([
                        '' => trans('plugins/car-manager::car-manager.car.placeholders.drive_type'),
                        'FWD' => 'FWD - Front-wheel drive',
                        'RWD' => 'RWD - Rear-wheel drive',
                        'AWD' => 'AWD - All-wheel drive',
                        '4WD' => '4WD - Four-wheel drive',
                    ])
            )
            ->add(
                'cylinders',
                NumberField::class,
                NumberFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.cylinders'))
                    ->min(0)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.cylinders'))
            )
            ->add(
                'insurance_info',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.insurance_info'))
                    ->colspan(2)
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.insurance_info'))
            )
            ->add('images[]', MediaImagesField::class, [
                'label' => trans('plugins/car-manager::car-manager.car.forms.images'),
                'values' => $this->getModel()->getKey() ? $this->getModel()->images : [],
                'colspan' => 2,
            ])
            ->when(! auth()->check() || auth()->check() && auth()->user()->hasPermission('car-manager.car-maintenance-histories.index'), function (FormAbstract $form) {
                $form
                    ->addMetaBoxes([
                        'service_histories' => [
                            'title' => trans('plugins/car-manager::car-manager.car.maintenance_history.name'),
                            'content' => view('plugins/car-manager::cars.maintenance-histories.index', [
                                'serviceHistories' => $this->getModel()->serviceHistories,
                            ])->render(),
                            'attributes' => [
                                'id' => 'maintenance-histories-table',
                            ],
                            'header_actions' => view('plugins/car-manager::cars.maintenance-histories.header-actions-button', [
                                'modalTarget' => '#add-service-history-modal',
                                'label' => trans('plugins/car-manager::car-manager.car.maintenance_history.forms.add_maintenance_history'),
                            ])->render(),
                            'has_table' => true,
                        ],
                    ]);
            })
            ->when(
                $this->getModel()->exists && ! $this->getModel()->is_for_sale && CarManagerHelper::isRentalBookingEnabled(),
                function (FormAbstract $form): void {
                    Assets::addScripts(['moment'])
                        ->addScriptsDirectly([
                            'vendor/core/plugins/car-manager/libraries/full-calendar/index.global.min.js',
                            'vendor/core/plugins/car-manager/js/car-pricing-calendar.js',
                        ]);

                    $form->addMetaBoxes([
                        'price-ranges' => [
                            'title' => trans('plugins/car-manager::car-manager.price_ranges.name'),
                            'content' => view('plugins/car-manager::forms.car-price-ranges', [
                                'car' => $this->getModel(),
                                'priceRanges' => $this->getModel()->priceRanges,
                            ])->render(),
                            'priority' => 2,
                        ],
                        'pricing-calendar' => [
                            'title' => trans('plugins/car-manager::car-manager.pricing_calendar.name'),
                            'content' => view('plugins/car-manager::forms.car-pricing-calendar', [
                                'car' => $this->getModel(),
                            ])->render(),
                            'priority' => 3,
                        ],
                    ]);
                }
            )
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(CarStatusEnum::labels())->required())
            ->when($this->getModel()->exists, function (FormAbstract $form): void {
                $form->add(
                    'moderation_status',
                    HtmlField::class,
                    HtmlFieldOption::make()
                        ->label(trans('plugins/car-manager::car-manager.car.forms.moderation_status'))
                        ->content(view('plugins/car-manager::cars.partials.moderation-status', [
                            'model' => $this->getModel(),
                        ])->render())
                );
            })
            ->when(CarManagerHelper::isMultiVendorEnabled(), function (FormAbstract $form): void {
                $form
                    ->add(
                        'author_id',
                        AutocompleteField::class,
                        AutocompleteFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.car.forms.customer'))
                            ->ajaxUrl(route('car-manager.customers.list'))
                            ->when($this->getModel()->author_id, function (AutocompleteFieldOption $option): void {
                                $option->choices([$this->model->author->id => $this->model->author->name]);
                            })
                            ->emptyValue(trans('plugins/car-manager::car-manager.car.forms.select_customer'))
                            ->allowClear()
                    );
            })
            ->add(
                'is_featured',
                OnOffField::class,
                IsFeaturedFieldOption::make()
            )
            ->add('order', NumberField::class, SortOrderFieldOption::make())
            ->add(
                'is_used',
                OnOffField::class,
                CheckboxFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.is_used'))
                    ->defaultValue(0)
            )
            ->add(
                'tags',
                TagField::class,
                TagFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.tags'))
                    ->choices($carTags)
                    ->selected(implode(',', $selectedTags))
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.tags'))
                    ->when(is_in_admin(true), function (FormFieldOptions $option): void {
                        $option->helperText(trans('plugins/car-manager::car-manager.car.forms.add_new_attribute', [
                            'url' => route('car-manager.car-tags.create'),
                        ]));
                    })
            )
            ->add(
                'categories[]',
                TreeCategoryField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.categories'))
                    ->choices($categoriesWithChildren)
                    ->when($this->getModel()->getKey(), function (SelectFieldOption $fieldOption) {
                        /**
                         * @var Car $car
                         */
                        $car = $this->getModel();

                        return $fieldOption->selected($car->categories()->pluck('cr_car_category_id')->all());
                    }, function (SelectFieldOption $fieldOption) {
                        return $fieldOption
                            ->selected(
                                CarCategory::query()
                                    ->where('is_default', 1)
                                    ->pluck('id')
                                    ->all()
                            );
                    })
            )
            ->add(
                'amenities',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.amenities'))
                    ->searchable()
                    ->multiple()
                    ->choices($carAmenities)
                    ->selected($selectedAmenities)
                    ->emptyValue(trans('plugins/car-manager::car-manager.car.placeholders.amenities'))
            )
            ->add(
                'colors',
                TagField::class,
                TagFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.car.forms.colors'))
                    ->choices($carColors)
                    ->selected(implode(',', $selectedColors))
                    ->placeholder(trans('plugins/car-manager::car-manager.car.placeholders.colors'))
            )
            ->setBreakFieldPoint('status');
    }
}
