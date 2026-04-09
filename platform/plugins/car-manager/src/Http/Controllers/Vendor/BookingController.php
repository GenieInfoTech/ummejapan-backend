<?php

namespace Botble\CarManager\Http\Controllers\Vendor;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Tables\Vendor\BookingTable;
use Illuminate\Http\Response;

class BookingController extends BaseController
{
    public function index(BookingTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::booking.name'));

        return $table->renderTable();
    }

    public function show(Booking $booking)
    {
        abort_if($booking->vendor_id != auth('customer')->id(), 403);

        $booking->loadMissing([
            'customer',
            'car.car',
            'car.pickupCity.state',
            'car.pickupCity.country',
            'car.returnCity.state',
            'car.returnCity.country',
            'services',
            'payment',
            'currency',
            'invoice',
        ]);

        $this->pageTitle(trans('plugins/car-manager::booking.booking_details') . ' ' . $booking->booking_number);

        return view('plugins/car-manager::themes.vendor-dashboard.bookings.show', compact('booking'));
    }

    public function print(Booking $booking): Response
    {
        abort_if($booking->vendor_id != auth('customer')->id(), 403);

        $booking->loadMissing([
            'customer',
            'car.car',
            'services',
            'payment',
            'currency',
        ]);

        return response()->view('plugins/car-manager::bookings.print', compact('booking'));
    }

    public function approve(Booking $booking): BaseHttpResponse
    {
        abort_if($booking->vendor_id != auth('customer')->id(), 403);

        if (! $booking->canBeApproved()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::booking.cannot_approve_booking'));
        }

        $booking->update(['status' => BookingStatusEnum::PROCESSING]);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::booking.booking_approved_successfully'));
    }

    public function cancel(Booking $booking): BaseHttpResponse
    {
        abort_if($booking->vendor_id != auth('customer')->id(), 403);

        if (! $booking->canBeCancelled()) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::booking.cannot_cancel_booking'));
        }

        $booking->update(['status' => BookingStatusEnum::CANCELLED]);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::booking.booking_cancelled_successfully'));
    }
}
