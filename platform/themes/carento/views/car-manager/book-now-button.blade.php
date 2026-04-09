@if (! $car->is_for_sale)
    @if (get_car_manager_setting('enable_off_site_booking', true) && $car->hasExternalBookingUrl())
        <div class="card-button"><a class="btn btn-gray" href="{{ $car->getExternalBookingRoute() }}" target="_blank">{{ __('Book Now') }}</a></div>
    @elseif (CarManagerHelper::isRentalBookingEnabled())
        <div class="card-button"><a class="btn btn-gray" href="{{ $carUrl ?? $car->url }}">{{ __('Book Now') }}</a></div>
    @endif
@endif
