<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Facades\Assets;
use Botble\Base\Forms\FieldOptions\DatePickerFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\DatePickerField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\CarManager\Http\Requests\CreateBookingRequest;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Models\Service;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Enums\PaymentStatusEnum;
use Carbon\Carbon;

class BookingCreateForm extends FormAbstract
{
    public function setup(): void
    {
        Assets::addScripts(['booking-create']);
        Assets::addScriptsDirectly('vendor/core/plugins/car-manager/js/booking-car-search.js');
        Assets::addScriptsDirectly('vendor/core/plugins/car-manager/js/customer-autocomplete.js');

        $today = Carbon::now();
        $tomorrow = Carbon::now()->addDay();
        $selectedStartDate = $today->format('Y-m-d');
        $selectedEndDate = $tomorrow->format('Y-m-d');

        $services = Service::query()
            ->select(['id', 'name', 'price', 'price_type'])
            ->where('status', 'published')
            ->get();

        $this
            ->model(Booking::class)
            ->setValidatorClass(CreateBookingRequest::class)
            ->withCustomFields()
            ->columns()
            ->add(
                'rental_start_date',
                DatePickerField::class,
                DatePickerFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.start_date'))
                    ->required()
                    ->value($selectedStartDate)
                    ->colspan(1)
            )
            ->add(
                'rental_end_date',
                DatePickerField::class,
                DatePickerFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.end_date'))
                    ->required()
                    ->value($selectedEndDate)
                    ->colspan(1)
            )
            ->add('search_cars', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.search-cars-button')->render(),
                'colspan' => 2,
            ])
            ->add('booking_form_container', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.car-selection-container')->render(),
                'colspan' => 2,
            ])
            ->add('car_id', 'hidden', [
                'value' => '',
                'attr' => [
                    'id' => 'car_id',
                ],
            ])
            ->add('booking_details_container', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.booking-details-header')->render(),
                'colspan' => 2,
            ])
            ->add('customer_search_container', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.customer-search')->render(),
                'colspan' => 2,
            ])
            ->add('customer_id', 'hidden', [
                'value' => '0',
                'attr' => [
                    'id' => 'customer_id',
                ],
            ])
            ->add('open_columns_wrapper', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.columns-wrapper')->render(),
            ])
            ->add(
                'name',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.customer_name'))
                    ->required()
                    ->colspan(1)
            )
            ->add(
                'email',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.email'))
                    ->required()
                    ->colspan(1)
            )
            ->add(
                'phone',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.phone'))
                    ->required()
                    ->colspan(1)
            )

            ->add(
                'note',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.note'))
                    ->rows(3)
                    ->placeholder(trans('plugins/car-manager::booking.note_placeholder'))
                    ->colspan(2)
            )
            ->add(
                'coupon_code',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::coupon.create_coupon_code'))
                    ->placeholder(trans('plugins/car-manager::coupon.enter_coupon_code'))
                    ->helperText(trans('plugins/car-manager::car-manager.src.coupon_code_helper'))
                    ->colspan(1)
            )
            ->add(
                'coupon_amount',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::car-manager.src.coupon_discount_amount'))
                    ->placeholder(trans('plugins/car-manager::car-manager.src.zero_placeholder'))
                    ->helperText(trans('plugins/car-manager::car-manager.src.coupon_discount_helper'))
                    ->colspan(1)
            )
            ->add('booking_details_end', 'html', [
                'html' => view('plugins/car-manager::bookings.partials.columns-wrapper-end')->render(),
            ]);

        if ($services->count()) {
            $servicesArray = $services->mapWithKeys(function ($service) {
                return [$service->id => $service];
            })->toArray();

            $this->addMetaBoxes([
                'services_box' => [
                    'title' => trans('plugins/car-manager::booking.services'),
                    'content' => view('plugins/car-manager::booking-services', [
                        'services' => $servicesArray,
                        'selectedServices' => [],
                    ])->render(),
                ],
            ]);
        }

        $this
            ->add(
                'payment_method',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.payment_method'))
                    ->choices(PaymentMethodEnum::labels())
                    ->helperText(trans('plugins/car-manager::booking.payment_method_helper'))
                    ->colspan(1)
            )
            ->add(
                'payment_status',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.payment_status'))
                    ->choices(PaymentStatusEnum::labels())
                    ->helperText(trans('plugins/car-manager::booking.payment_status_helper'))
                    ->colspan(1)
            )
            ->add(
                'transaction_id',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/car-manager::booking.transaction_id'))
                    ->helperText(trans('plugins/car-manager::booking.transaction_id_helper'))
                    ->placeholder(trans('plugins/car-manager::booking.transaction_id'))
                    ->colspan(1)
            )
            ->add(
                'status',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('core/base::tables.status'))
                    ->choices(BookingStatusEnum::labels())
                    ->selected(BookingStatusEnum::PENDING)
            )
            ->setBreakFieldPoint('status');
    }
}
