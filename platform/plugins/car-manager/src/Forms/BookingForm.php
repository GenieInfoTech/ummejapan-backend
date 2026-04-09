<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\CarManager\Http\Requests\UpdateBookingRequest;
use Botble\CarManager\Models\Booking;

class BookingForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Booking::class)
            ->setValidatorClass(UpdateBookingRequest::class)
            ->withCustomFields()
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(BookingStatusEnum::labels()))
            ->setBreakFieldPoint('status')
            ->addMetaBoxes([
                'information' => [
                    'title' => trans('plugins/car-manager::booking.booking_information'),
                    'content' => view('plugins/car-manager::bookings.information', ['booking' => $this->getModel()])->render(),
                    'attributes' => [
                        'style' => 'margin-top: 0',
                    ],
                ],
            ]);
    }
}
