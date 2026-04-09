<?php

namespace Botble\CarManager\Http\Requests\Fronts;

use Botble\Location\Models\City;
use Botble\Support\Http\Requests\Request;

class BookingRequest extends Request
{
    public function rules(): array
    {
        $hasCities = is_plugin_active('location')
            && City::query()->wherePublished()->exists();

        $cityRules = $hasCities
            ? ['required', 'exists:cities,id']
            : ['nullable'];

        return [
            'car_id' => ['required', 'exists:cr_cars,id'],
            'rental_start_date' => ['required', 'string', 'date', 'after_or_equal:today'],
            'rental_start_time' => ['required', 'string', 'date_format:H:i'],
            'rental_end_date' => ['required', 'string', 'date', 'after_or_equal:rental_start_date'],
            'rental_end_time' => ['required', 'string', 'date_format:H:i'],
            'pickup_city_id' => $cityRules,
            'return_city_id' => $cityRules,
        ];
    }
}
