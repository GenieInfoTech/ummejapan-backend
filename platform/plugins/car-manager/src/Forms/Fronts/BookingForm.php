<?php

namespace Botble\CarManager\Forms\Fronts;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\DatePickerFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\MultiChecklistFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\Fields\DateField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\MultiCheckListField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\CarManager\Facades\CarManagerHelper;
use Botble\CarManager\Forms\Fronts\Auth\FieldOptions\TextFieldOption;
use Botble\CarManager\Http\Requests\Fronts\BookingRequest;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\Service;
use Botble\Location\Models\City;
use Botble\Theme\Facades\Theme;
use Botble\Theme\FormFront;
use Carbon\Carbon;

class BookingForm extends FormFront
{
    public function setup(): void
    {
        Theme::asset()->add('booking-css', 'vendor/core/plugins/car-manager/css/front-booking-form.css', version: get_cms_version());
        Theme::asset()->container('footer')->add('booking-js', 'vendor/core/plugins/car-manager/js/front-booking-form.js', version: get_cms_version());

        $carId = $this->model['car_id'] ?? null;

        if (! $carId) {
            return;
        }

        $car = Car::query()->whereKey($carId)->first();

        if (! $car) {
            return;
        }

        $dateFormat = CarManagerHelper::getDateFormat();

        $defaultStartDate = Carbon::now()->format($dateFormat);
        $defaultEndDate = Carbon::now()->addDay()->format($dateFormat);

        $startDate = BaseHelper::stringify(request()->query('rental_start_date', $defaultStartDate));
        $endDate = BaseHelper::stringify(request()->query('rental_end_date', $defaultEndDate));

        $startDateParsed = rescue(fn () => Carbon::createFromFormat($dateFormat, $startDate), null, false);
        $endDateParsed = rescue(fn () => Carbon::createFromFormat($dateFormat, $endDate), null, false);

        if (! $startDateParsed) {
            $startDate = $defaultStartDate;
        }

        if (! $endDateParsed) {
            $endDate = $defaultEndDate;
        }

        $startTime = BaseHelper::stringify(request()->query('rental_start_time', '09:00'));
        $endTime = BaseHelper::stringify(request()->query('rental_end_time', '09:00'));

        $rentalPrice = $car->getCarRentalPrice($startDate, $endDate);

        $taxAmount = $car->calculateTaxAmount($rentalPrice);
        $taxInfo = $car->getTaxInfo($taxAmount);
        $totalAmount = $rentalPrice + $taxAmount;

        $cities = is_plugin_active('location')
            ? City::query()->wherePublished()->orderBy('name')->pluck('name', 'id')->all()
            : [];

        // Default pickup/return to car's own city when available
        $defaultCityId = $car->city_id ?? null;

        $services = Service::query()->select(['id', 'name', 'price', 'currency_id'])->wherePublished()->get();

        $serviceOptions = [];

        foreach ($services as $service) {
            $serviceOptions[$service->id] = $service->name . ' - ' . $service->price_text;
        }

        // Generate time options (every 30 minutes)
        $timeOptions = [];
        for ($hour = 0; $hour < 24; $hour++) {
            for ($minute = 0; $minute < 60; $minute += 30) {
                $time = sprintf('%02d:%02d', $hour, $minute);
                $timeOptions[$time] = $time;
            }
        }

        $this
            ->contentOnly()
            ->setUrl(route('public.booking'))
            ->model(Booking::class)
            ->setValidatorClass(BookingRequest::class)
            ->setFormOption('class', 'booking-form')
            ->setFormOption('data-estimate-url', route('public.ajax.booking.estimate'))
            ->add(
                'car_id',
                'hidden',
                TextFieldOption::make()
                    ->value($carId)
            )
            ->add(
                'rental_start_date',
                DateField::class,
                DatePickerFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.start_date'))
                    ->value($startDate)
                    ->required()
            )
            ->add(
                'rental_start_time',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.start_time'))
                    ->choices($timeOptions)
                    ->selected($startTime)
                    ->required()
            )
            ->add(
                'rental_end_date',
                DateField::class,
                DatePickerFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.end_date'))
                    ->value($endDate)
                    ->required()
            )
            ->add(
                'rental_end_time',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.end_time'))
                    ->choices($timeOptions)
                    ->selected($endTime)
                    ->required()
            )
            ->when(! empty($cities), function (BookingForm $form) use ($cities, $defaultCityId): void {
                $form
                    ->add(
                        'pickup_city_id',
                        SelectField::class,
                        SelectFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.src.pickup_city'))
                            ->choices($cities)
                            ->selected($defaultCityId)
                            ->required()
                    )
                    ->add(
                        'return_city_id',
                        SelectField::class,
                        SelectFieldOption::make()
                            ->label(trans('plugins/car-manager::car-manager.src.return_city'))
                            ->choices($cities)
                            ->selected($defaultCityId)
                            ->required()
                    );
            })
            ->add(
                'service_ids[]',
                MultiCheckListField::class,
                MultiChecklistFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.additional_services'))
                    ->choices($serviceOptions)
                    ->colspan(2)
            )
            ->add('border_wrapper_after', HtmlField::class, HtmlFieldOption::make()->content('<div class="border-wrapper-after"></div>')->colspan(2))
            ->add(
                'total_estimate',
                HtmlField::class,
                HtmlFieldOption::make()
                    ->view('plugins/car-manager::cars.partials.booking-form-estimate', [
                        'total' => $totalAmount,
                        'subtotal' => $rentalPrice,
                        'tax' => $taxAmount,
                        'taxInfo' => $taxInfo,
                        'currencyId' => $car->currency_id,
                    ])
                    ->colspan(2)
            )
            ->add(
                'submit',
                'submit',
                ButtonFieldOption::make()
                    ->cssClass('btn btn-primary')
                    ->label(trans('plugins/car-manager::car-manager.src.book_now'))
            );
    }
}
