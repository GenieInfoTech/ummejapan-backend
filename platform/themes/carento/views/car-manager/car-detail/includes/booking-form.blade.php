@if (get_car_manager_setting('enable_off_site_booking', true) && $car->hasExternalBookingUrl())
    <div class="booking-form">
        <div class="head-booking-form">
            <p class="text-xl-bold neutral-1000">{{ __('Rent This Vehicle') }}</p>
        </div>
        <div class="content-booking-form">
            <div class="text-center">
                <a href="{{ $car->getExternalBookingRoute() }}" class="btn btn-book w-100">{{ __('Book Now') }}</a>
                <p class="mt-2 small text-muted">{{ __('You will be redirected to an external booking site') }}</p>
            </div>
        </div>
    </div>
@elseif (CarManagerHelper::isRentalBookingEnabled())
    <div class="booking-form">
        <div class="head-booking-form">
            <p class="text-xl-bold neutral-1000">{{ __('Rent This Vehicle') }}</p>
        </div>
        <div class="content-booking-form">
            {!!
                \Botble\CarManager\Forms\Fronts\BookingForm::createFromArray([
                    'car_id' => $car->id,
                ])
                ->modify('submit', 'submit', ['attr' => ['class' => 'btn btn-book']])
                ->renderForm()
            !!}
        </div>
    </div>
@endif
