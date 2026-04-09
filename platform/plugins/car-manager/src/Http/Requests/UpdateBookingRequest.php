<?php

namespace Botble\CarManager\Http\Requests;

use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends Request
{
    public function rules(): array
    {
        return [
            'status' => Rule::in(BookingStatusEnum::values()),
        ];
    }
}
