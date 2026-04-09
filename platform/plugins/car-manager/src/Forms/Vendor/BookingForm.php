<?php

namespace Botble\CarManager\Forms\Vendor;

use Botble\CarManager\Forms\BookingForm as BaseBookingForm;

class BookingForm extends BaseBookingForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->template('plugins/car-manager::themes.vendor-dashboard.cars.form')
            ->removeMetaBox('information')
            ->addMetaBoxes([
                'information' => [
                    'title' => trans('plugins/car-manager::booking.booking_information'),
                    'content' => view('plugins/car-manager::bookings.information', [
                        'booking' => $this->getModel(),
                        'route' => 'car-manager.vendor.invoices.generate',
                    ])->render(),
                    'attributes' => [
                        'style' => 'margin-top: 0',
                    ],
                ],
            ]);
    }
}
